import 'package:audio_service/audio_service.dart';
import 'package:flutter/material.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import 'music_player_view.dart';
import 'music_session.dart';

class MusicLibrary extends StatefulWidget {
  const MusicLibrary({required this.api, super.key});
  final ApiClient api;

  @override
  State<MusicLibrary> createState() => _MusicLibraryState();
}

class _MusicLibraryState extends State<MusicLibrary> {
  final _search = TextEditingController();
  final _songs = <Map<String, dynamic>>[];
  final _stars = <int>{};
  List<String> _categories = [];
  String? _category;
  int? _next = 1;
  bool _favorite = false;
  bool _loading = false;
  bool _failed = false;

  @override
  void initState() {
    super.initState();
    _read(reset: true);
  }

  Future<void> _read({bool reset = false}) async {
    if (_loading || (!reset && _next == null)) return;
    setState(() {
      _loading = true;
      _failed = false;
    });
    try {
      final query = Uri(
        path: '/api/v1/music',
        queryParameters: {
          'page': '${reset ? 1 : _next}',
          if (_favorite) 'favorites': '1',
          if (_search.text.trim().isNotEmpty) 'q': _search.text.trim(),
          'category': ?_category,
        },
      );
      final data = await widget.api.get(query.toString(), authenticated: true);
      if (!mounted) return;
      setState(() {
        if (reset) {
          _songs.clear();
          _stars.clear();
        }
        _songs.addAll((data['items'] as List).cast<Map<String, dynamic>>());
        _stars.addAll((data['favorite_ids'] as List).cast<int>());
        _categories = (data['categories'] as List).cast<String>();
        _next = data['next_page'] as int?;
      });
    } on Exception {
      if (mounted) setState(() => _failed = true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _star(int id) async {
    final value = !_stars.contains(id);
    try {
      await widget.api.send(
        'PUT',
        '/api/v1/music/tracks/$id/favorite',
        authenticated: true,
        body: {'favorite': value},
      );
      if (mounted) {
        setState(() {
          if (value) {
            _stars.add(id);
          } else {
            _stars.remove(id);
            if (_favorite) _songs.removeWhere((row) => row['id'] == id);
          }
        });
      }
    } on Exception {
      if (mounted) setState(() => _failed = true);
    }
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final locale = Localizations.localeOf(context).languageCode;
    return RefreshIndicator(
      onRefresh: () => _read(reset: true),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: AppSpace.padding,
        children: [
          TextField(
            controller: _search,
            maxLength: 100,
            decoration: InputDecoration(
              labelText: l.musicSearch,
              suffixIcon: IconButton(
                tooltip: l.musicSearch,
                icon: const Icon(Icons.search),
                onPressed: () => _read(reset: true),
              ),
            ),
            onSubmitted: (_) => _read(reset: true),
          ),
          DropdownButton<String>(
            value: _category ?? '',
            isExpanded: true,
            items: [
              DropdownMenuItem(value: '', child: Text(l.libraryCategories)),
              for (final category in _categories)
                DropdownMenuItem(value: category, child: Text(category)),
            ],
            onChanged: _loading
                ? null
                : (value) {
                    setState(() => _category = value == '' ? null : value);
                    _read(reset: true);
                  },
          ),
          SwitchListTile(
            title: Text(l.musicFavorites),
            value: _favorite,
            onChanged: _loading
                ? null
                : (value) {
                    setState(() => _favorite = value);
                    _read(reset: true);
                  },
          ),
          AppButton(
            label: l.musicPlaylists,
            onPressed: () => Navigator.of(context).push<void>(
              MaterialPageRoute(
                builder: (_) =>
                    MusicPlaylists(api: widget.api, available: List.of(_songs)),
              ),
            ),
          ),
          if (_loading && _songs.isEmpty)
            SkeletonList(label: l.checkingConnection),
          if (_failed)
            ErrorRetry(
              message: l.serverUnavailable,
              retryLabel: l.retry,
              onRetry: () => _read(reset: true),
            ),
          if (!_loading && !_failed && _songs.isEmpty)
            EmptyState(title: l.tabMusic, message: l.communityEmpty),
          for (final (index, row) in _songs.indexed)
            AppCard(
              child: ListTile(
                title: Text((row['title'] as Map)[locale] as String),
                subtitle: Text(row['artist'] as String),
                onTap: () => playMusic(context, widget.api, _songs, index),
                trailing: IconButton(
                  tooltip: l.musicFavorites,
                  icon: Icon(
                    _stars.contains(row['id'])
                        ? Icons.favorite
                        : Icons.favorite_border,
                  ),
                  onPressed: () => _star(row['id'] as int),
                ),
              ),
            ),
          if (!_loading && _next != null)
            AppButton(label: l.communityMore, onPressed: _read),
        ],
      ),
    );
  }
}

Future<void> playMusic(
  BuildContext context,
  ApiClient api,
  List<Map<String, dynamic>> rows,
  int index,
) async {
  final locale = Localizations.localeOf(context).languageCode;
  final items = rows
      .map(
        (row) => MediaItem(
          id: row['id'].toString(),
          title: (row['title'] as Map)[locale] as String,
          artist: row['artist'] as String,
        ),
      )
      .toList();
  try {
    final session = await MusicSession.open();
    if (!context.mounted) return;
    session.start(api, items, index);
    Navigator.of(context, rootNavigator: true).push<void>(
      MaterialPageRoute(builder: (_) => MusicPlayerView(session: session)),
    );
  } on Exception {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context)!.musicUnavailable)),
      );
    }
  }
}

class MusicPlaylists extends StatefulWidget {
  const MusicPlaylists({required this.api, required this.available, super.key});
  final ApiClient api;
  final List<Map<String, dynamic>> available;

  @override
  State<MusicPlaylists> createState() => _MusicPlaylistsState();
}

class _MusicPlaylistsState extends State<MusicPlaylists> {
  late Future<Map<String, dynamic>> _data = _read();
  int _page = 1;
  int? _opened;
  bool _failed = false;

  Future<Map<String, dynamic>> _read() => widget.api.get(
    _opened == null
        ? '/api/v1/music/playlists?page=$_page'
        : '/api/v1/music/playlists/$_opened',
    authenticated: true,
  );

  void _reload() => setState(() {
    _failed = false;
    _data = _read();
  });

  Future<void> _edit(Map? playlist, List<Map<String, dynamic>> editing) async {
    final values = await showDialog<Map<String, Object?>>(
      context: context,
      builder: (_) => _PlaylistForm(
        name: playlist?['name']?.toString() ?? '',
        existing: editing,
        available: widget.available,
      ),
    );
    if (!mounted || values == null) return;
    try {
      final id = playlist?['id'];
      await widget.api.send(
        id == null ? 'POST' : 'PUT',
        id == null ? '/api/v1/music/playlists' : '/api/v1/music/playlists/$id',
        body: values,
        authenticated: true,
      );
      if (mounted) _reload();
    } on Exception {
      if (mounted) setState(() => _failed = true);
    }
  }

  Future<void> _delete(int id) async {
    final l = AppLocalizations.of(context)!;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (_) => AppDialog(
        title: l.musicDelete,
        message: l.musicDeleteConfirm,
        cancel: l.authCancel,
        confirm: l.musicDelete,
        destructive: true,
      ),
    );
    if (confirmed != true || !mounted) return;
    try {
      await widget.api.send(
        'DELETE',
        '/api/v1/music/playlists/$id',
        authenticated: true,
      );
      if (mounted) {
        setState(() {
          _opened = null;
          _data = _read();
        });
      }
    } on Exception {
      if (mounted) setState(() => _failed = true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final locale = Localizations.localeOf(context).languageCode;
    return Scaffold(
      appBar: AppBar(title: Text(l.musicPlaylists)),
      body: FutureBuilder(
        future: _data,
        builder: (context, snapshot) {
          if (snapshot.hasError) {
            return ErrorRetry(
              message: l.serverUnavailable,
              retryLabel: l.retry,
              onRetry: _reload,
            );
          }
          final data = snapshot.data;
          if (data == null) return SkeletonList(label: l.checkingConnection);
          final playlist = data['playlist'] as Map?;
          final rows = (data['items'] as List).cast<Map<String, dynamic>>();
          return ListView(
            padding: AppSpace.padding,
            children: [
              if (_failed) Text(l.serverUnavailable),
              if (playlist == null) ...[
                AppButton(
                  label: l.musicNewPlaylist,
                  onPressed: () => _edit(null, const []),
                ),
                for (final row in rows)
                  ListTile(
                    title: Text(row['name'] as String),
                    onTap: () => setState(() {
                      _opened = row['id'] as int;
                      _data = _read();
                    }),
                  ),
                if (_page > 1)
                  AppButton(
                    label: l.profilePrevious,
                    onPressed: () => setState(() {
                      _page--;
                      _data = _read();
                    }),
                  ),
                if (data['next_page'] case final int next)
                  AppButton(
                    label: l.communityMore,
                    onPressed: () => setState(() {
                      _page = next;
                      _data = _read();
                    }),
                  ),
              ] else ...[
                Text(playlist['name'] as String, style: AppType.title),
                TextButton(
                  onPressed: () => setState(() {
                    _opened = null;
                    _data = _read();
                  }),
                  child: Text(l.musicPlaylists),
                ),
                if (playlist['user_id'] != null)
                  Wrap(
                    children: [
                      TextButton(
                        onPressed: () => _edit(playlist, rows),
                        child: Text(l.profileSave),
                      ),
                      TextButton(
                        onPressed: () => _delete(playlist['id'] as int),
                        child: Text(l.musicDelete),
                      ),
                    ],
                  ),
                for (final (index, song) in rows.indexed)
                  ListTile(
                    title: Text((song['title'] as Map)[locale] as String),
                    subtitle: Text(song['artist'] as String),
                    onTap: () => playMusic(context, widget.api, rows, index),
                  ),
              ],
            ],
          );
        },
      ),
    );
  }
}

class _PlaylistForm extends StatefulWidget {
  const _PlaylistForm({
    required this.name,
    required this.existing,
    required this.available,
  });
  final String name;
  final List<Map<String, dynamic>> existing;
  final List<Map<String, dynamic>> available;

  @override
  State<_PlaylistForm> createState() => _PlaylistFormState();
}

class _PlaylistFormState extends State<_PlaylistForm> {
  late final _name = TextEditingController(text: widget.name);
  late final _tracks = <int>{
    for (final row in widget.existing) row['id'] as int,
  };

  @override
  void dispose() {
    _name.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final locale = Localizations.localeOf(context).languageCode;
    final songs = <int, Map<String, dynamic>>{
      for (final song in [...widget.existing, ...widget.available])
        song['id'] as int: song,
    };
    return AlertDialog(
      title: Text(l.musicNewPlaylist),
      scrollable: true,
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          TextField(
            controller: _name,
            maxLength: 120,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(labelText: l.helpSubject),
          ),
          for (final song in songs.values)
            CheckboxListTile(
              title: Text((song['title'] as Map)[locale] as String),
              value: _tracks.contains(song['id']),
              onChanged: (value) => setState(() {
                final id = song['id'] as int;
                if (value == true && _tracks.length < 100) {
                  _tracks.add(id);
                } else {
                  _tracks.remove(id);
                }
              }),
            ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(l.authCancel),
        ),
        TextButton(
          onPressed: _name.text.trim().isEmpty
              ? null
              : () => Navigator.pop(context, {
                  'name': _name.text.trim(),
                  'tracks': _tracks.toList(),
                }),
          child: Text(l.profileSave),
        ),
      ],
    );
  }
}
