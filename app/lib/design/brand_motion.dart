import 'motion_widgets.dart';
import 'package:flutter/material.dart';
class BrandLoading extends StatelessWidget {
 const BrandLoading({super.key, required this.label});
 final String label;
 @override Widget build(BuildContext context) => Center(child: Semantics(liveRegion: true, child: Column(mainAxisSize: MainAxisSize.min, children: [const PulseDecoration(kind: 'steam'),TweenAnimationBuilder<double>(tween: Tween(begin: 0, end: 1), duration: MediaQuery.disableAnimationsOf(context) ? Duration.zero : const Duration(milliseconds: 350), builder: (_, value, child) => Opacity(opacity: value, child: child), child: Image.asset('assets/brand/brand_logo.png', height: 120, errorBuilder: (_, __, ___) => const Icon(Icons.coffee_outlined, size: 80))), const SizedBox(height: 16), Text(label)])));
}
