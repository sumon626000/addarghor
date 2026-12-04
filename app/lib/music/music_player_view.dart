import 'package:audio_service/audio_service.dart';
import 'package:flutter/material.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../l10n/generated/app_localizations.dart';
import 'music_session.dart';

class MusicMiniPlayer extends StatelessWidget {
  const MusicMiniPlayer({super.key});

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<MusicSession?>(
      valueListenable: MusicSession.current,
      builder: (context, session, _) {
        if (session == null) return const SizedBox.shrink();
        return StreamBuilder<MediaItem?>(
          stream: session.mediaItem,
          builder: (context, snapshot) {
            final item = snapshot.data;
            if (item == null) return const SizedBox.shrink();
            final l = AppLocalizations.of(context)!;
            return Material(
              color: AppColors.cream,
              child: ListTile(
                title: Text(
                  item.title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                subtitle: Text(
                  item.artist ?? '',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                onTap: () =>
                    Navigator.of(context, rootNavigator: true).push<void>(
                      MaterialPageRoute(
                        builder: (_) => MusicPlayerView(session: session),
                      ),
                    ),
                trailing: StreamBuilder<PlaybackState>(
                  stream: session.playbackState,
                  builder: (context, state) {
                    final playing = state.data?.playing == true;
                    return IconButton(
                      tooltip: playing ? l.musicPause : l.musicPlay,
                      icon: Icon(playing ? Icons.pause : Icons.play_arrow),
                      onPressed: session.loading
                          ? null
                          : playing
                          ? session.pause
                          : session.play,
                    );
                  },
                ),
              ),
            );
          },
        );
      },
    );
  }
}

class MusicPlayerView extends StatelessWidget {
  const MusicPlayerView({required this.session, super.key});
  final MusicSession session;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.tabMusic)),
      body: SafeArea(
        child: ListenableBuilder(
          listenable: session.changed,
          builder: (context, _) => StreamBuilder<MediaItem?>(
            stream: session.mediaItem,
            builder: (context, snapshot) {
              final item = snapshot.data;
              return ListView(
                padding: AppSpace.padding,
                children: [
                  if (item != null) ...[
                    const Icon(Icons.music_note, size: AppMetrics.qr),
                    Text(
                      item.title,
                      style: AppType.display,
                      textAlign: TextAlign.center,
                    ),
                    Text(item.artist ?? '', textAlign: TextAlign.center),
                  ],
                  if (session.loading) const LinearProgressIndicator(),
                  if (session.failed) Text(l.musicUnavailable),
                  StreamBuilder<Duration>(
                    stream: session.player.positionStream,
                    builder: (context, state) {
                      final total = item?.duration?.inMilliseconds ?? 0;
                      final position = (state.data?.inMilliseconds ?? 0).clamp(
                        0,
                        total,
                      );
                      return Slider(
                        min: 0,
                        max: total == 0 ? 1 : total.toDouble(),
                        value: position.toDouble(),
                        onChanged: total > 0 && !session.loading
                            ? (value) => session.seek(
                                Duration(milliseconds: value.round()),
                              )
                            : null,
                      );
                    },
                  ),
                  StreamBuilder<PlaybackState>(
                    stream: session.playbackState,
                    builder: (context, state) {
                      final playing = state.data?.playing == true;
                      final buffering =
                          state.data?.processingState ==
                          AudioProcessingState.buffering;
                      return Column(
                        children: [
                          if (buffering) const LinearProgressIndicator(),
                          Wrap(
                            alignment: WrapAlignment.center,
                            children: [
                              IconButton(
                                tooltip: l.profilePrevious,
                                icon: const Icon(Icons.skip_previous),
                                onPressed: session.skipToPrevious,
                              ),
                              IconButton(
                                tooltip: playing ? l.musicPause : l.musicPlay,
                                icon: Icon(
                                  playing ? Icons.pause : Icons.play_arrow,
                                ),
                                onPressed: session.loading
                                    ? null
                                    : playing
                                    ? session.pause
                                    : session.play,
                              ),
                              IconButton(
                                tooltip: l.libraryNext,
                                icon: const Icon(Icons.skip_next),
                                onPressed: session.skipToNext,
                              ),
                              IconButton(
                                tooltip: l.musicStop,
                                icon: const Icon(Icons.stop),
                                onPressed: session.stop,
                              ),
                            ],
                          ),
                        ],
                      );
                    },
                  ),
                  SwitchListTile(
                    title: Text(l.musicShuffle),
                    value: session.shuffle,
                    onChanged: (_) => session.toggleShuffle(),
                  ),
                  ListTile(
                    title: Text(l.musicRepeat),
                    subtitle: Text(switch (session.repeat) {
                      1 => l.musicRepeatOne,
                      2 => l.musicRepeatAll,
                      _ => l.musicOff,
                    }),
                    onTap: session.cycleRepeat,
                  ),
                  ListTile(
                    title: Text(l.musicSleep),
                    subtitle: Text(
                      session.sleepActive ? l.musicOn : l.musicOff,
                    ),
                    onTap: () async {
                      final minutes = await showModalBottomSheet<int>(
                        context: context,
                        builder: (sheet) => SafeArea(
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              ListTile(
                                title: Text(l.musicOff),
                                onTap: () => Navigator.pop(sheet, 0),
                              ),
                              for (final choice in [15, 30, 45, 60])
                                ListTile(
                                  title: Text(l.musicMinutes(choice)),
                                  onTap: () => Navigator.pop(sheet, choice),
                                ),
                            ],
                          ),
                        ),
                      );
                      if (minutes != null) session.setSleep(minutes);
                    },
                  ),
                  AppButton(
                    label: l.musicQueue,
                    onPressed: () => showModalBottomSheet<void>(
                      context: context,
                      builder: (sheet) => ListView(
                        padding: AppSpace.padding,
                        children: [
                          for (final (index, song) in session.tracks.indexed)
                            ListTile(
                              selected: index == session.index,
                              title: Text(song.title),
                              subtitle: Text(song.artist ?? ''),
                              onTap: () {
                                Navigator.pop(sheet);
                                session.pick(index);
                              },
                            ),
                        ],
                      ),
                    ),
                  ),
                ],
              );
            },
          ),
        ),
      ),
    );
  }
}
