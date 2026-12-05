import 'package:flutter/material.dart';
import 'adda_tokens.dart';
class AddaButton extends StatelessWidget {
  const AddaButton({super.key, required this.label, required this.onPressed, this.busy = false});
  final String label;
  final VoidCallback? onPressed;
  final bool busy;
  @override
  Widget build(BuildContext context) => FilledButton(
    onPressed: busy ? null : onPressed,
    style: FilledButton.styleFrom(minimumSize: const Size(AddaTokens.minTap, AddaTokens.minTap), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12))),
    child: busy ? Row(mainAxisSize: MainAxisSize.min, children: [const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2)), const SizedBox(width: 8), Flexible(child: Text(label))]) : Text(label),
  );
}
