import 'package:flutter/material.dart';
/// Reusable page transition, not a PDF/EPUB renderer or physical page curl.
class BookPageTurn extends StatelessWidget {
  const BookPageTurn({super.key, required this.page, required this.child, this.forward = true});
  final int page;
  final Widget child;
  final bool forward;
  @override
  Widget build(BuildContext context) {
    final reduced = MediaQuery.of(context).disableAnimations;
    return AnimatedSwitcher(
      duration: reduced ? Duration.zero : const Duration(milliseconds: 320),
      transitionBuilder: (widget, animation) => AnimatedBuilder(
        animation: animation, child: widget,
        builder: (context, content) => Transform(
          alignment: forward ? Alignment.centerLeft : Alignment.centerRight,
          transform: Matrix4.identity()..setEntry(3, 2, 0.001)..rotateY((1-animation.value)*(forward ? -0.9 : 0.9)),
          child: FadeTransition(opacity: animation, child: content),
        ),
      ),
      child: KeyedSubtree(key: ValueKey(page), child: child),
    );
  }
}
