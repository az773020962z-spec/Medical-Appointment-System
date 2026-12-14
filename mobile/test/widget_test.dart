import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/main.dart';

void main() {
  testWidgets('patient can check the connection and retry', (tester) async {
    final first = Completer<bool>();
    var calls = 0;
    await tester.pumpWidget(
      MyApp(
        checkConnection: () => ++calls == 1 ? first.future : Future.value(true),
      ),
    );
    await tester.tap(find.text('اتصال المركز'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 400));
    expect(find.byType(CircularProgressIndicator), findsOneWidget);
    first.complete(false);
    await tester.pumpAndSettle();
    await tester.tap(find.text('إعادة المحاولة'));
    await tester.pumpAndSettle();
    expect(find.text('خادم المركز متصل'), findsOneWidget);
  });
}
