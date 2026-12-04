import 'dart:async';
import 'dart:math';

import 'package:audio_service/audio_service.dart';
import 'package:flutter/foundation.dart';
import 'package:just_audio/just_audio.dart';

import '../network/api_client.dart';

class MusicSession extends BaseAudioHandler with SeekHandler {
  MusicSession() {
    player.playbackEventStream.listen((_) => _broadcast());
    player.durationStream.listen((duration) {
      final item = mediaItem.value;
      if (item != null && duration != null) {
        mediaItem.add(item.copyWith(duration: duration));
      }
    });
    player.processingStateStream.listen((state) {
      if (state == ProcessingState.completed && !_loading) {
        unawaited(_complete());
      }
    });
    player.errorStream.listen((_) => _markFailed());
  }

  static final current = ValueNotifier<MusicSession?>(null);
  static Future<MusicSession>? _starting;

  static Future<MusicSession> open() => _starting ??= _start();

  static Future<MusicSession> _start() async {
    try {
      final handler = await AudioService.init(
        builder: MusicSession.new,
        config: const AudioServiceConfig(
          androidNotificationChannelId: 'com.addarghor.music',
          androidNotificationChannelName: 'Addar Ghor',
          androidStopForegroundOnPause: false,
        ),
      );
      current.value = handler;
      return handler;
    } on Object {
      _starting = null;
      rethrow;
    }
  }

  final player = AudioPlayer();
  final changed = ValueNotifier<int>(0);
  List<MediaItem> _original = [];
  List<MediaItem> _order = [];
  int _index = 0;
  int _generation = 0;
  bool _loading = false;
  bool _failed = false;
  bool shuffle = false;
  bool addaPaused = false;
  int repeat = 0;
  Timer? _sleep;
  ApiClient? _api;

  bool get failed => _failed;
  bool get loading => _loading;
  int get index => _index;
  bool get sleepActive => _sleep?.isActive == true;
  List<MediaItem> get tracks => List.unmodifiable(_order);

  Future<void> start(ApiClient api, List<MediaItem> items, int index) async {
    if (items.isEmpty || index < 0 || index >= items.length) return;
    _api = api;
    _original = List.of(items);
    _order = List.of(items);
    shuffle = false;
    await pick(index);
  }

  Future<void> pick(
    int index, {
    Duration initialPosition = Duration.zero,
  }) async {
    if (addaPaused || index < 0 || index >= _order.length || _api == null) {
      return;
    }
    final generation = ++_generation;
    _index = index;
    _loading = true;
    _failed = false;
    final item = _order[index];
    mediaItem.add(item);
    _changed();
    try {
      await player.pause();
      final api = _api!;
      final data = await api.send(
        'POST',
        '/api/v1/music/tracks/${item.id}/ticket',
        authenticated: true,
      );
      if (generation != _generation) return;
      final uri = Uri.parse(api.origin).replace(
        path: '/api/v1/music/tracks/${item.id}/stream',
        queryParameters: {'ticket': data['ticket'] as String},
      );
      await player
          .setAudioSource(
            AudioSource.uri(uri),
            initialPosition: initialPosition,
          )
          .timeout(const Duration(seconds: 25));
      if (generation == _generation) unawaited(_play());
    } on Exception {
      if (generation == _generation) _markFailed();
    } finally {
      if (generation == _generation) {
        _loading = false;
        _changed();
      }
    }
  }

  @override
  Future<void> play() async {
    if (addaPaused || _loading || _order.isEmpty) return;
    if (_failed) {
      await pick(_index, initialPosition: player.position);
      return;
    }
    if (player.processingState == ProcessingState.completed) {
      await seek(Duration.zero);
    }
    unawaited(_play());
  }

  Future<void> _play() async {
    if (addaPaused) return;
    try {
      await player.play();
    } on Exception {
      _markFailed();
    }
  }

  @override
  Future<void> pause() => player.pause();

  @override
  Future<void> seek(Duration position) => player.seek(position);

  @override
  Future<void> skipToNext() async {
    if (_index + 1 < _order.length) {
      await pick(_index + 1);
    } else if (repeat == 2 && _order.isNotEmpty) {
      await pick(0);
    }
  }

  @override
  Future<void> skipToPrevious() async {
    if (_index > 0 && player.position < const Duration(seconds: 4)) {
      await pick(_index - 1);
    } else {
      await seek(Duration.zero);
    }
  }

  @override
  Future<void> skipToQueueItem(int index) => pick(index);

  Future<void> _complete() async {
    if (repeat == 1) {
      await seek(Duration.zero);
      unawaited(_play());
    } else if (_index + 1 < _order.length || repeat == 2) {
      await skipToNext();
    } else {
      await pause();
    }
  }

  void toggleShuffle() {
    if (_order.length < 2) return;
    final selected = _order[_index];
    shuffle = !shuffle;
    _order = List.of(_original);
    if (shuffle) {
      _order.remove(selected);
      _order.shuffle(Random());
      _order.insert(0, selected);
    }
    _index = _order.indexOf(selected);
    _changed();
  }

  void cycleRepeat() {
    repeat = (repeat + 1) % 3;
    _changed();
  }

  void setSleep(int minutes) {
    _sleep?.cancel();
    _sleep = minutes > 0
        ? Timer(Duration(minutes: minutes), () {
            unawaited(pause());
            _changed();
          })
        : null;
    _changed();
  }

  @override
  Future<void> stop() async {
    _generation++;
    setSleep(0);
    _original = [];
    _order = [];
    _api = null;
    _loading = false;
    _failed = false;
    mediaItem.add(null);
    await player.stop();
    _changed();
    await super.stop();
  }

  void _markFailed() {
    _failed = true;
    _changed();
  }

  void _changed() {
    queue.add(_order);
    changed.value++;
    _broadcast();
  }

  void _broadcast() {
    final state = player.processingState;
    playbackState.add(
      PlaybackState(
        controls: [
          MediaControl.skipToPrevious,
          if (player.playing) MediaControl.pause else MediaControl.play,
          MediaControl.skipToNext,
          MediaControl.stop,
        ],
        androidCompactActionIndices: const [0, 1, 2],
        systemActions: const {MediaAction.seek},
        processingState: _loading
            ? AudioProcessingState.loading
            : _failed
            ? AudioProcessingState.error
            : switch (state) {
                ProcessingState.idle => AudioProcessingState.idle,
                ProcessingState.loading => AudioProcessingState.loading,
                ProcessingState.buffering => AudioProcessingState.buffering,
                ProcessingState.ready => AudioProcessingState.ready,
                ProcessingState.completed => AudioProcessingState.completed,
              },
        playing: player.playing && !_failed && !_loading,
        updatePosition: player.position,
        bufferedPosition: player.bufferedPosition,
        speed: player.speed,
        queueIndex: _order.isEmpty ? null : _index,
      ),
    );
  }
}
