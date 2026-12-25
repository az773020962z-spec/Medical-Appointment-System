import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/core/widgets/password_strength_indicator.dart';
import 'package:medical/features/profile/presentation/password_change_card.dart';
import 'password_card_test.dart' as fixture;

void main() {
  testWidgets('only new password changes the meter, weak but valid submits', (
    t,
  ) async {
    final repo = fixture.Fake();
    t.view.physicalSize = const Size(320, 600);
    t.view.devicePixelRatio = 1;
    addTearDown(t.view.resetPhysicalSize);
    addTearDown(t.view.resetDevicePixelRatio);
    await t.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: SingleChildScrollView(
            child: PasswordChangeCard(
              repository: repo,
              onSessionResult: (_) {},
            ),
          ),
        ),
      ),
    );
    final fields = find.byType(TextField);
    expect(find.byType(PasswordStrengthIndicator), findsOneWidget);
    await t.enterText(fields.first, 'a' * 15);
    await t.enterText(fields.last, 'ب' * 15);
    await t.pumpAndSettle();
    expect(find.textContaining('لم تُدخل'), findsOneWidget);
    await t.enterText(fields.at(1), 'ب' * 15);
    await t.pumpAndSettle();
    expect(find.textContaining('ضعيفة'), findsOneWidget);
    final toggle = find.byTooltip('إظهار كلمة المرور الجديدة');
    await t.ensureVisible(toggle);
    await t.pumpAndSettle();
    await t.tap(toggle);
    await t.pumpAndSettle();
    expect(t.widget<TextField>(fields.at(1)).obscureText, isFalse);
    await t.tap(find.byTooltip('إخفاء كلمة المرور الجديدة'));
    await t.pumpAndSettle();
    expect(t.widget<TextField>(fields.at(1)).obscureText, isTrue);
    final button = find.byType(FilledButton);
    await t.ensureVisible(button);
    await t.pumpAndSettle();
    await t.tap(button);
    await t.pump();
    expect(repo.calls, 1);
    expect(t.takeException(), isNull);
  });
}
