import 'package:adda_er_ghor/design/motion_widgets.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';

Widget pulse({required bool tickerEnabled, bool reduceMotion = false}) {
  return MediaQuery(
    data: MediaQueryData(disableAnimations: reduceMotion),
    child: TickerMode(
      enabled: tickerEnabled,
      child: const PulseDecoration(kind: 'typing'),
    ),
  );
}

void main() {
  testWidgets('pulse follows ticker mode and reduced motion', (tester) async {
    await tester.pumpWidget(pulse(tickerEnabled: false));
    expect(tester.binding.transientCallbackCount, 0);

    await tester.pumpWidget(pulse(tickerEnabled: true));
    expect(tester.binding.transientCallbackCount, greaterThan(0));

    await tester.pumpWidget(pulse(tickerEnabled: true, reduceMotion: true));
    expect(tester.binding.transientCallbackCount, 0);

    await tester.pumpWidget(pulse(tickerEnabled: true));
    expect(tester.binding.transientCallbackCount, greaterThan(0));

    await tester.pumpWidget(pulse(tickerEnabled: false));
    expect(tester.binding.transientCallbackCount, 0);
  });
}
