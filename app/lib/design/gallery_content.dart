import 'package:flutter/material.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import 'app_theme.dart';
import 'chat.dart';
import 'content_cards.dart';
import 'controls.dart';
import 'states.dart';

class GalleryChat extends StatefulWidget {
  const GalleryChat({super.key});

  @override
  State<GalleryChat> createState() => _GalleryChatState();
}

class _GalleryChatState extends State<GalleryChat> {
  String? _sentMessage;
  bool _retried = false;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final formats = AppFormats(Localizations.localeOf(context));
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Center(child: SectionHeader(l.galleryDate)),
        const SizedBox(height: AppSpace.md),
        MessageBubble(
          message: l.galleryIncoming,
          time: formats.time(DateTime(2026, 12, 2, 16, 15)),
          own: false,
          sender: l.galleryMember,
        ),
        const SizedBox(height: AppSpace.sm),
        for (final (delivery, label) in [
          (MessageDelivery.sending, l.gallerySending),
          (MessageDelivery.sent, l.gallerySent),
          (MessageDelivery.seen, l.gallerySeen),
          (
            _retried ? MessageDelivery.sent : MessageDelivery.failed,
            _retried ? l.gallerySent : l.retry,
          ),
        ]) ...[
          MessageBubble(
            message: l.galleryOutgoing,
            time: formats.time(DateTime(2026, 12, 2, 16, 15)),
            own: true,
            delivery: delivery,
            deliveryLabel: label,
            onRetry: delivery == MessageDelivery.failed
                ? () => setState(() => _retried = true)
                : null,
          ),
          const SizedBox(height: AppSpace.sm),
        ],
        if (_sentMessage case final message?)
          MessageBubble(
            message: message,
            time: formats.time(DateTime(2026, 12, 2, 16, 15)),
            own: true,
            delivery: MessageDelivery.sent,
            deliveryLabel: l.gallerySent,
          ),
        TypingIndicator(l.galleryTyping),
        const SizedBox(height: AppSpace.sm),
        MessageComposer(
          hint: l.galleryMessage,
          sendLabel: l.gallerySend,
          emojiLabel: l.galleryEmoji,
          onSend: (message) => setState(() => _sentMessage = message),
          onEmoji: () => AppSheet.show<void>(
            context,
            builder: (sheetContext) => Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SectionHeader(l.galleryNoEmoji),
                Wrap(
                  children: [
                    for (final symbol in ['🙂', '☕', '❤️'])
                      TextButton(
                        onPressed: () {
                          setState(() => _sentMessage = symbol);
                          Navigator.pop(sheetContext);
                        },
                        child: Text(symbol),
                      ),
                  ],
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: AppSpace.md),
        SectionHeader(l.galleryDisabled),
        MessageComposer(
          hint: l.galleryMessage,
          sendLabel: l.gallerySend,
          emojiLabel: l.galleryEmoji,
          onSend: (message) => setState(() => _sentMessage = message),
          enabled: false,
        ),
      ],
    );
  }
}

class GalleryCards extends StatefulWidget {
  const GalleryCards({super.key});

  @override
  State<GalleryCards> createState() => _GalleryCardsState();
}

class _GalleryCardsState extends State<GalleryCards> {
  bool _playing = false;
  bool _booked = false;
  int _page = 1;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final formats = AppFormats(Localizations.localeOf(context));
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        MembershipCard(
          title: l.galleryMembership,
          detail: l.galleryMembershipDetail,
          status: StatusChip(l.gallerySuccess, tone: StatusTone.success),
          action: AppButton(
            label: l.galleryRenew,
            action: AppAction.secondary,
            onPressed: () {
              AppSnack.show(context, l.gallerySaved);
            },
          ),
        ),
        const SizedBox(height: AppSpace.md),
        AddaCard(
          title: l.galleryAdda,
          detail: l.galleryAddaDetail,
          status: _booked
              ? StatusChip(l.gallerySuccess, tone: StatusTone.success)
              : null,
          action: AppButton(
            label: l.galleryBooking,
            onPressed: _booked ? null : () => setState(() => _booked = true),
          ),
        ),
        const SizedBox(height: AppSpace.sm),
        PriceTag(formats.bdt(50000)),
        const SizedBox(height: AppSpace.md),
        MiniPlayer(
          title: l.galleryMusic,
          actionLabel: _playing ? l.galleryPause : l.galleryPlay,
          playing: _playing,
          onToggle: () => setState(() => _playing = !_playing),
        ),
        const SizedBox(height: AppSpace.md),
        ReaderControls(
          pageLabel: l.galleryPageProgress(
            formats.number(_page),
            formats.number(2),
          ),
          previousLabel: l.galleryPrevious,
          nextLabel: l.galleryNext,
          onPrevious: _page == 2 ? () => setState(() => _page = 1) : null,
          onNext: _page == 1 ? () => setState(() => _page = 2) : null,
        ),
        const SizedBox(height: AppSpace.md),
        QrCard(
          title: l.galleryQr,
          detail: l.galleryQrPreview,
          code: const Icon(
            Icons.qr_code_2,
            color: AppColors.brown,
            size: AppMetrics.qr,
          ),
        ),
      ],
    );
  }
}
