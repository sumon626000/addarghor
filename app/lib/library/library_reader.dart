import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/app_formats.dart';
import '../l10n/api_error_text.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import 'offline_editions.dart';

class LibraryReader extends StatefulWidget {
  const LibraryReader({
    required this.api,
    required this.edition,
    required this.title,
    required this.member,
    this.saved,
    this.offlineAllowed = false,
    this.sample = false,
    super.key,
  });

  final ApiClient api;
  final int edition;
  final String title;
  final int member;
  final bool offlineAllowed;
  final bool sample;
  final Map<String, dynamic>? saved;

  @override
  State<LibraryReader> createState() => _LibraryReaderState();
}

class _LibraryReaderState extends State<LibraryReader> {
  static const _native = MethodChannel('addar/library');
  late final _copies = OfflineEditions(widget.member);
  late final AppLifecycleListener _lifecycle;
  late final Timer _expiryTimer;
  Map<String, dynamic>? _grant;
  Map<String, dynamic> _marks = {};
  Uint8List? _image;
  MemoryImage? _currentImage;
  int _page = 1;
  int _count = 0;
  int _downloaded = 0;
  int _theme = 0;
  bool _busy = true;
  bool _failed = false;
  bool _downloading = false;
  bool _saved = false;
  bool get _offline => widget.saved != null;
  String get _path => '/api/v1/library/editions/${widget.edition}';

  @override
  void initState() {
    super.initState();
    _lifecycle = AppLifecycleListener(onResume: _checkOffline);
    _expiryTimer = Timer.periodic(
      const Duration(seconds: 20),
      (_) => _checkOffline(),
    );
    _open();
  }

  void _checkOffline() {
    final until = DateTime.tryParse(widget.saved?['until']?.toString() ?? '');
    if (_offline &&
        mounted &&
        until != null &&
        !DateTime.now().isBefore(until)) {
      _dropImage();
      setState(() {
        _image = null;
        _failed = true;
      });
    }
  }

  Future<void> _open() async {
    try {
      await _native.invokeMethod<void>('secureReader', true);
      if (_offline) {
        _page = widget.saved!['position'] as int? ?? 1;
        _count = widget.saved!['pages'] as int;
      } else {
        await _renew();
        _page = (_grant!['last_page'] as int).clamp(1, _count);
        if (!widget.sample) await _loadMarks();
      }
      if (mounted) await _show(_page);
    } on Exception {
      if (mounted) {
        setState(() {
          _busy = false;
          _failed = true;
        });
      }
    }
  }

  Future<void> _renew({bool download = false}) async {
    _grant = await widget.api.send(
      'POST',
      '$_path/grant',
      authenticated: true,
      body: {'offline': download, 'sample': widget.sample},
    );
    _count = _grant!['page_count'] as int;
  }

  Future<Uint8List> _remotePage(int page) async {
    try {
      return await widget.api.libraryPage(
        widget.edition,
        page,
        _grant!['ticket'] as String,
      );
    } on ApiFailure catch (error) {
      if (error.code != ApiErrorCode.forbidden) rethrow;
      await _renew();
      return widget.api.libraryPage(
        widget.edition,
        page,
        _grant!['ticket'] as String,
      );
    }
  }

  void _dropImage() {
    final image = _currentImage;
    if (image != null) unawaited(image.evict());
    _currentImage = null;
  }

  Future<void> _show(int page) async {
    setState(() {
      _busy = true;
      _failed = false;
    });
    try {
      final bytes = _offline
          ? await _copies.page(widget.edition, page)
          : await _remotePage(page);
      if (!mounted) return;
      _dropImage();
      setState(() {
        _page = page;
        _image = bytes;
        _currentImage = MemoryImage(bytes);
      });
      if (!_offline && !widget.sample) {
        try {
          await widget.api.send(
            'PUT',
            '$_path/progress',
            authenticated: true,
            body: {'page': page},
          );
        } on Exception {
          // A failed progress save does not prevent reading the requested page.
        }
      }
    } on Exception {
      if (_offline) _dropImage();
      if (mounted) {
        setState(() {
          if (_offline) _image = null;
          _failed = true;
        });
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _loadMarks() async {
    try {
      final data = await widget.api.get(
        '$_path/annotations',
        authenticated: true,
      );
      if (mounted) {
        setState(
          () => _marks = {
            for (final mark in (data['items'] as List).cast<Map>())
              mark['page'].toString(): mark,
          },
        );
      }
    } on Exception {
      // Reading remains available when annotation fetch fails.
    }
  }

  Future<void> _editMark() async {
    final l = AppLocalizations.of(context)!;
    final mark = _marks['$_page'] as Map?;
    final page = _page;
    final result = await showDialog<Map<String, Object?>>(
      context: context,
      builder: (_) => _PageNote(
        note: mark?['note']?.toString() ?? '',
        bookmarked: mark?['bookmarked'] == true,
      ),
    );
    if (!mounted || result == null) return;
    try {
      await widget.api.send(
        'PUT',
        '$_path/annotations/$page',
        authenticated: true,
        body: result,
      );
      await _loadMarks();
    } on Exception {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(l.serverUnavailable)));
      }
    }
  }

  Future<void> _savedPages() async {
    final l = AppLocalizations.of(context)!;
    final fmt = AppFormats(Localizations.localeOf(context));
    final next = await showModalBottomSheet<int>(
      context: context,
      builder: (sheet) => ListView(
        padding: AppSpace.padding,
        children: [
          for (final entry in _marks.entries)
            ListTile(
              title: Text(
                l.libraryPage(
                  fmt.number(int.parse(entry.key)),
                  fmt.number(_count),
                ),
              ),
              subtitle: Text((entry.value as Map)['note']?.toString() ?? ''),
              onTap: () => Navigator.pop(sheet, int.parse(entry.key)),
            ),
        ],
      ),
    );
    if (next != null && mounted) await _show(next);
  }

  Future<void> _download() async {
    if (_downloading) return;
    setState(() {
      _downloading = true;
      _downloaded = 0;
    });
    try {
      await _renew(download: true);
      await _copies.save(
        edition: widget.edition,
        title: widget.title,
        grant: _grant!,
        active: () => mounted,
        readPage: (page) async {
          await Future<void>.delayed(const Duration(milliseconds: 1200));
          return _remotePage(page);
        },
        progress: (count) {
          if (mounted) setState(() => _downloaded = count);
        },
      );
      if (mounted) setState(() => _saved = true);
    } on Exception {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context)!.libraryDownloadFailed),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _downloading = false);
    }
  }

  @override
  void dispose() {
    _expiryTimer.cancel();
    _lifecycle.dispose();
    _dropImage();
    unawaited(
      _native
          .invokeMethod<void>('secureReader', false)
          .catchError((Object _) {}),
    );
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final format = AppFormats(Localizations.localeOf(context));
    final watermark = (widget.saved?['watermark'] ?? _grant?['watermark'] ?? '')
        .toString();
    final paper = [
      AppColors.white,
      AppColors.readerNight,
      AppColors.readerSepia,
    ][_theme];
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.title),
        actions: [
          if (!_offline && !widget.sample && _count > 0) ...[
            IconButton(
              tooltip: l.libraryNote,
              icon: const Icon(Icons.bookmark_add_outlined),
              onPressed: _busy ? null : _editMark,
            ),
            if (_marks.isNotEmpty)
              IconButton(
                tooltip: l.libraryBookmarks,
                icon: const Icon(Icons.bookmarks_outlined),
                onPressed: _savedPages,
              ),
          ],
          PopupMenuButton<int>(
            tooltip: l.libraryTheme,
            onSelected: (value) => setState(() => _theme = value),
            itemBuilder: (_) => [
              PopupMenuItem(value: 0, child: Text(l.libraryLight)),
              PopupMenuItem(value: 1, child: Text(l.libraryNight)),
              PopupMenuItem(value: 2, child: Text(l.librarySepia)),
            ],
          ),
        ],
      ),
      body: SafeArea(
        child: Column(
          children: [
            if (_failed)
              ErrorRetry(
                message: l.libraryPageUnavailable,
                retryLabel: l.retry,
                onRetry: _count == 0 ? _open : () => _show(_page),
              ),
            if (_busy) const LinearProgressIndicator(),
            Expanded(
              child: _image == null
                  ? const SizedBox.shrink()
                  : ColoredBox(
                      color: paper,
                      child: InteractiveViewer(
                        key: ValueKey(_page),
                        maxScale: 5,
                        child: Center(
                          child: Stack(
                            alignment: Alignment.center,
                            children: [
                              ColorFiltered(
                                colorFilter: switch (_theme) {
                                  1 => const ColorFilter.matrix([
                                    -1,
                                    0,
                                    0,
                                    0,
                                    255,
                                    0,
                                    -1,
                                    0,
                                    0,
                                    255,
                                    0,
                                    0,
                                    -1,
                                    0,
                                    255,
                                    0,
                                    0,
                                    0,
                                    1,
                                    0,
                                  ]),
                                  2 => ColorFilter.mode(
                                    paper,
                                    BlendMode.multiply,
                                  ),
                                  _ => const ColorFilter.mode(
                                    AppColors.transparent,
                                    BlendMode.dst,
                                  ),
                                },
                                child: Image(
                                  image: _currentImage!,
                                  fit: BoxFit.contain,
                                ),
                              ),
                              if (watermark.isNotEmpty)
                                IgnorePointer(
                                  child: Transform.rotate(
                                    angle: -.36,
                                    child: Text(
                                      watermark,
                                      style: AppType.display.copyWith(
                                        color:
                                            (_theme == 1
                                                    ? AppColors.white
                                                    : AppColors.ink)
                                                .withValues(alpha: .22),
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ),
                    ),
            ),
            if (_count > 0)
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                children: [
                  IconButton(
                    tooltip: l.profilePrevious,
                    icon: const Icon(Icons.chevron_left),
                    onPressed: _busy || _page <= 1
                        ? null
                        : () => _show(_page - 1),
                  ),
                  Text(
                    l.libraryPage(format.number(_page), format.number(_count)),
                  ),
                  IconButton(
                    tooltip: l.libraryNext,
                    icon: const Icon(Icons.chevron_right),
                    onPressed: _busy || _page >= _count
                        ? null
                        : () => _show(_page + 1),
                  ),
                ],
              ),
            if (widget.offlineAllowed && !_offline && _count > 0)
              Padding(
                padding: AppSpace.padding,
                child: _downloading
                    ? LinearProgressIndicator(
                        value: _downloaded / _count,
                        semanticsLabel: l.libraryDownload,
                      )
                    : _saved
                    ? Text(l.librarySaved)
                    : AppButton(label: l.libraryDownload, onPressed: _download),
              ),
          ],
        ),
      ),
    );
  }
}

class _PageNote extends StatefulWidget {
  const _PageNote({required this.note, required this.bookmarked});
  final String note;
  final bool bookmarked;

  @override
  State<_PageNote> createState() => _PageNoteState();
}

class _PageNoteState extends State<_PageNote> {
  late final _note = TextEditingController(text: widget.note);
  late bool _bookmarked = widget.bookmarked;

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return AlertDialog(
      title: Text(l.libraryNote),
      scrollable: true,
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          SwitchListTile(
            title: Text(l.libraryBookmark),
            value: _bookmarked,
            onChanged: (value) => setState(() => _bookmarked = value),
          ),
          TextField(
            controller: _note,
            maxLength: 2000,
            maxLines: 4,
            decoration: InputDecoration(labelText: l.libraryNote),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(l.authCancel),
        ),
        TextButton(
          onPressed: () => Navigator.pop(context, {
            'bookmarked': _bookmarked,
            'note': _note.text.trim(),
          }),
          child: Text(l.profileSave),
        ),
      ],
    );
  }
}
