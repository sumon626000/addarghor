import 'package:flutter/material.dart';
import 'app_theme.dart';
import 'controls.dart';

enum MessageDelivery {
  sending(Icons.schedule),
  sent(Icons.done),
  seen(Icons.done_all),
  failed(Icons.error_outline);

  const MessageDelivery(this.icon);
  final IconData icon;
}

class MessageBubble extends StatelessWidget {
  const MessageBubble({
    required this.message,
    required this.time,
    required this.own,
    this.sender,
    this.delivery,
    this.deliveryLabel,
    this.onRetry,
    super.key,
  });

  final String message;
  final String time;
  final bool own;
  final String? sender;
  final MessageDelivery? delivery;
  final String? deliveryLabel;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
    builder: (context, constraints) => Align(
      alignment: own ? Alignment.centerRight : Alignment.centerLeft,
      child: ConstrainedBox(
        constraints: BoxConstraints(
          maxWidth: constraints.maxWidth * AppMetrics.bubbleFraction,
        ),
        child: Material(
          color: own ? AppColors.ownMessage : AppColors.white,
          shape: RoundedRectangleBorder(
            side: const BorderSide(color: AppColors.border),
            borderRadius: BorderRadius.circular(AppMetrics.bubbleRadius),
          ),
          child: Padding(
            padding: const EdgeInsets.all(AppSpace.md),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                if (sender case final name?)
                  Text(
                    name,
                    style: AppType.small.copyWith(color: AppColors.brown),
                  ),
                Text(message),
                const SizedBox(height: AppSpace.xs),
                Wrap(
                  spacing: AppSpace.xs,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    Text(
                      time,
                      style: AppType.timestamp.copyWith(color: AppColors.muted),
                    ),
                    if (delivery case final status?)
                      Icon(
                        status.icon,
                        size: AppSpace.lg,
                        semanticLabel: deliveryLabel,
                        color: status == MessageDelivery.failed
                            ? AppColors.red
                            : AppColors.brown,
                      ),
                  ],
                ),
                if ((onRetry, deliveryLabel) case (final retry?, final label?))
                  AppButton(
                    label: label,
                    action: AppAction.secondary,
                    onPressed: retry,
                  ),
              ],
            ),
          ),
        ),
      ),
    ),
  );
}

class MessageComposer extends StatefulWidget {
  const MessageComposer({
    required this.hint,
    required this.sendLabel,
    required this.emojiLabel,
    required this.onSend,
    this.onEmoji,
    this.enabled = true,
    super.key,
  });

  final String hint;
  final String sendLabel;
  final String emojiLabel;
  final ValueChanged<String> onSend;
  final VoidCallback? onEmoji;
  final bool enabled;

  @override
  State<MessageComposer> createState() => _MessageComposerState();
}

class _MessageComposerState extends State<MessageComposer> {
  final _controller = TextEditingController();

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _send() {
    final message = _controller.text.trim();
    if (message.isEmpty) return;
    widget.onSend(message);
    _controller.clear();
  }

  @override
  Widget build(BuildContext context) => Row(
    crossAxisAlignment: CrossAxisAlignment.center,
    children: [
      if (widget.onEmoji != null)
        IconButton(
          tooltip: widget.emojiLabel,
          onPressed: widget.enabled ? widget.onEmoji : null,
          icon: const Icon(Icons.emoji_emotions_outlined),
        ),
      Expanded(
        child: AppTextField(
          label: widget.hint,
          controller: _controller,
          enabled: widget.enabled,
        ),
      ),
      ValueListenableBuilder<TextEditingValue>(
        valueListenable: _controller,
        builder: (context, value, _) => IconButton(
          tooltip: widget.sendLabel,
          onPressed: widget.enabled && value.text.trim().isNotEmpty
              ? _send
              : null,
          icon: const Icon(Icons.send_outlined),
        ),
      ),
    ],
  );
}

class TypingIndicator extends StatelessWidget {
  const TypingIndicator(this.label, {super.key});

  final String label;

  @override
  Widget build(BuildContext context) => Wrap(
    spacing: AppSpace.sm,
    runSpacing: AppSpace.xs,
    crossAxisAlignment: WrapCrossAlignment.center,
    children: [
      const ExcludeSemantics(
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            _TypingDot(),
            SizedBox(width: AppSpace.xs),
            _TypingDot(),
            SizedBox(width: AppSpace.xs),
            _TypingDot(),
          ],
        ),
      ),
      Text(label, style: AppType.small.copyWith(color: AppColors.muted)),
    ],
  );
}

class _TypingDot extends StatelessWidget {
  const _TypingDot();

  @override
  Widget build(BuildContext context) => const SizedBox.square(
    dimension: AppSpace.xs,
    child: DecoratedBox(
      decoration: BoxDecoration(shape: BoxShape.circle, color: AppColors.muted),
    ),
  );
}
