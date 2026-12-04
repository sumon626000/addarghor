import 'dart:async';
import 'dart:convert';

import 'package:flutter/widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../l10n/api_error_text.dart';
import '../account/member_api.dart';
import '../network/public_cache.dart';

enum NavStyle {
  sixTabs,
  fiveTabsProfileTop;

  static NavStyle fromWire(String? value) =>
      value == 'five_tabs_profile_top' ? fiveTabsProfileTop : sixTabs;
}

enum MemberAccess {
  foundation,
  signedOut,
  profileRequired,
  restricted,
  membershipRequired,
  member,
}

enum ShellConnection { checking, online, offline, failed }

typedef StartupPreferences = ({Locale locale, bool onboarded});

abstract interface class ShellPreferences {
  Future<StartupPreferences> load();
  Future<void> save(StartupPreferences value);
}

class LocalShellPreferences implements ShellPreferences {
  final _prefs = SharedPreferencesAsync();

  static const _key = 'addar.shell.preferences.v1';

  @override
  Future<StartupPreferences> load() async {
    const defaults = (locale: Locale('bn'), onboarded: false);
    final raw = await _prefs.getString(_key);
    if (raw == null) return defaults;
    try {
      final data = jsonDecode(raw);
      if (data is! Map) return defaults;
      return (
        locale: Locale(data['locale'] == 'en' ? 'en' : 'bn'),
        onboarded: data['onboarded'] == true,
      );
    } on FormatException {
      return defaults;
    }
  }

  @override
  Future<void> save(StartupPreferences value) => _prefs.setString(
    _key,
    jsonEncode({
      'locale': value.locale.languageCode,
      'onboarded': value.onboarded,
    }),
  );
}

class ShellController extends ChangeNotifier {
  ShellController({
    required this._preferences,
    required this._probe,
    required this._networkChanges,
    this._networkAvailable,
    this._config,
    this.memberApi,
    this._navStyle = NavStyle.sixTabs,
    this._access = MemberAccess.foundation,
  });

  final MemberApi? memberApi;
  Map<dynamic, dynamic> _flags = const {};
  bool _full = false;
  bool fullFlag(String key) => _full && _flags[key] == true;
  bool get emailOtp => _flags['auth_method'] == 'email_otp';
  MemberAccount? _account;
  int _accountGeneration = 0;

  MemberAccount? get account => _account;

  void updateAccount(MemberAccount? account) {
    if (_closed) return;
    _accountGeneration++;
    _account = account;
    _access = switch (account) {
      null => MemberAccess.signedOut,
      MemberAccount(status: final status) when status != 'active' =>
        MemberAccess.restricted,
      MemberAccount(complete: false) => MemberAccess.profileRequired,
      MemberAccount(membershipRequired: true) =>
        MemberAccess.membershipRequired,
      _ => MemberAccess.member,
    };
    notifyListeners();
  }

  Future<void> refreshAccount() async {
    final api = memberApi;
    if (api == null) return;
    final generation = _accountGeneration;
    try {
      final account = await api.restore();
      if (!_closed &&
          generation == _accountGeneration &&
          (account != null || _account != null)) {
        updateAccount(account);
      }
    } on ApiFailure catch (error) {
      if (!_closed &&
          generation == _accountGeneration &&
          error.code == ApiErrorCode.unauthenticated) {
        updateAccount(null);
      }
    } on Exception {
      // Keep the current account during a temporary connection or storage failure.
    }
  }

  final ShellPreferences _preferences;
  final Future<bool> Function() _probe;
  final Stream<bool> _networkChanges;
  final Future<bool> Function()? _networkAvailable;
  final PublicCache<NavStyle>? _config;
  Future<void>? _configLoad;
  StreamSubscription<bool>? _subscription;
  Future<void> _lastWrite = Future.value();
  bool _closed = false;
  int _probeGeneration = 0;

  Locale _locale = const Locale('bn');
  bool _onboarded = false;
  bool _ready = false;
  NavStyle _navStyle;
  MemberAccess _access;
  ShellConnection _connection = ShellConnection.checking;
  ApiErrorCode? _failure;

  Locale get locale => _locale;
  bool get onboarded => _onboarded;
  bool get ready => _ready;
  NavStyle get navStyle => _navStyle;
  MemberAccess get access => _access;
  ShellConnection get connection => _connection;
  ApiErrorCode? get failure => _failure;

  Future<void> start() async {
    _configLoad = _loadConfig();
    _subscription = _networkChanges.distinct().listen((available) {
      if (available) {
        unawaited(recheck());
      } else {
        _probeGeneration++;
        _setConnection(ShellConnection.offline);
      }
    });
    unawaited(recheck());

    try {
      final saved = await _preferences.load().timeout(
        const Duration(milliseconds: 1400),
      );
      if (_closed) return;
      _locale = saved.locale;
      _onboarded = saved.onboarded;
    } on Exception {
      if (_closed) return;
    }
    _ready = true;
    notifyListeners();
  }

  void setLanguage(Locale locale) {
    if (locale == _locale) return;
    _locale = locale;
    notifyListeners();
    _save();
  }

  void finishOnboarding() {
    if (_onboarded) return;
    _onboarded = true;
    notifyListeners();
    _save();
  }

  void setAccess(MemberAccess access) {
    if (_access == access) return;
    _access = access;
    notifyListeners();
  }

  void setNavStyle(NavStyle navStyle) {
    if (_navStyle == navStyle) return;
    _navStyle = navStyle;
    notifyListeners();
  }

  Future<void> recheck() async {
    final generation = ++_probeGeneration;
    _failure = null;
    _setConnection(ShellConnection.checking);
    final ShellConnection result;
    try {
      final networkAvailable = _networkAvailable;
      if (networkAvailable != null && !await networkAvailable()) {
        if (!_closed && generation == _probeGeneration) {
          _setConnection(ShellConnection.offline);
        }
        return;
      }
      if (_closed || generation != _probeGeneration) return;
      result = await _probe() ? ShellConnection.online : ShellConnection.failed;
    } on Exception catch (error) {
      if (!_closed && generation == _probeGeneration) {
        _failure = error is ApiFailure ? error.code : null;
        _setConnection(ShellConnection.failed);
      }
      return;
    }
    if (!_closed && generation == _probeGeneration) {
      _setConnection(result);
      if (result == ShellConnection.online) {
        unawaited(_refreshConfig());
        unawaited(refreshAccount());
      }
    }
  }

  Future<void> _loadConfig() async {
    final config = await _config?.cached();
    if (!_closed && config != null) setNavStyle(config);
  }

  Future<void> _refreshConfig() async {
    await _configLoad;
    if (_closed || _connection != ShellConnection.online) return;
    final config = await _config?.refreshIfStale();
    if (!_closed && config != null) setNavStyle(config);
    final api = memberApi;
    if (api != null) {
      try {
        final data = await api.client.get('/api/v1/config');
        if (_closed) return;
        _flags = data['flags'] is Map ? data['flags'] as Map : const {};
        _full = data['launch_profile'] == 'FULL';
        notifyListeners();
      } on Exception {
        // Keep the last configuration while connectivity is interrupted.
      }
    }
  }

  void _setConnection(ShellConnection state) {
    if (_closed || _connection == state) return;
    _connection = state;
    notifyListeners();
  }

  void _save() {
    final saved = (locale: _locale, onboarded: _onboarded);
    _lastWrite = _lastWrite.then((_) async {
      try {
        await _preferences.save(saved);
      } on Exception {
        // The current session remains usable if storage is unavailable.
      }
    });
  }

  @override
  void dispose() {
    _closed = true;
    unawaited(_subscription?.cancel());
    super.dispose();
  }
}
