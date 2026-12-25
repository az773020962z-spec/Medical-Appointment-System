import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/core/widgets/password_strength_indicator.dart';
import 'package:medical/features/authentication/presentation/registration_card.dart';
import 'package:medical/features/authentication/presentation/registration_state.dart';

void main() {
  testWidgets('equal RTL segments, reduced motion, byte limit and large text', (
    t,
  ) async {
    final c = TextEditingController();
    addTearDown(c.dispose);
    await t.pumpWidget(
      MaterialApp(
        home: MediaQuery(
          data: const MediaQueryData(
            disableAnimations: true,
            textScaler: TextScaler.linear(2),
          ),
          child: Scaffold(
            body: SingleChildScrollView(
              child: SizedBox(
                width: 240,
                child: PasswordStrengthIndicator(controller: c),
              ),
            ),
          ),
        ),
      ),
    );
    final bars = find.byWidgetPredicate(
      (w) => w is AnimatedContainer && w.constraints?.maxHeight == 6,
    );
    expect(bars, findsNWidgets(4));
    for (var i = 0; i < 4; i++) {
      expect(t.getSize(bars.at(i)).width, closeTo(55.5, 0.01));
      expect(t.widget<AnimatedContainer>(bars.at(i)).duration, Duration.zero);
    }
    expect(t.getCenter(bars.first).dx, greaterThan(t.getCenter(bars.last).dx));
    c.text = 'س' * 37;
    await t.pumpAndSettle();
    expect(find.textContaining('تجاوزت 72'), findsOneWidget);
    expect(find.textContaining('نصيحة'), findsNothing);
    c.text = 'قمر شتاء رصيفان';
    await t.pumpAndSettle();
    expect(find.bySemanticsLabel('قوة كلمة المرور · قوية'), findsOneWidget);
    expect(find.textContaining('نصيحة'), findsOneWidget);
    expect(t.takeException(), isNull);
  });

  testWidgets(
    'registration meter follows typing, paste, visibility and deletion on narrow screen',
    (t) async {
      t.view.physicalSize = const Size(320, 640);
      t.view.devicePixelRatio = 1;
      addTearDown(t.view.resetPhysicalSize);
      addTearDown(t.view.resetDevicePixelRatio);
      await t.pumpWidget(
        MaterialApp(
          home: MediaQuery(
            data: const MediaQueryData(
              size: Size(320, 640),
              viewInsets: EdgeInsets.only(bottom: 230),
              textScaler: TextScaler.linear(1.3),
            ),
            child: const Scaffold(
              body: SingleChildScrollView(
                child: RegistrationCard(state: RegistrationState()),
              ),
            ),
          ),
        ),
      );
      final field = find.byType(TextField).at(2);
      expect(find.byType(PasswordStrengthIndicator), findsOneWidget);
      expect(find.textContaining('لم تُدخل'), findsOneWidget);
      await t.enterText(field, 'س' * 15);
      await t.pumpAndSettle();
      expect(find.textContaining('ضعيفة'), findsOneWidget);
      final show = find.byTooltip('إظهار كلمة المرور');
      await t.ensureVisible(show);
      await t.pumpAndSettle();
      await t.tap(show);
      await t.pumpAndSettle();
      expect(t.widget<TextField>(field).obscureText, isFalse);
      await t.tap(find.byTooltip('إخفاء كلمة المرور'));
      await t.pumpAndSettle();
      expect(t.widget<TextField>(field).obscureText, isTrue);
      await t.enterText(field, '');
      final messenger = t.binding.defaultBinaryMessenger;
      messenger.setMockMethodCallHandler(
        SystemChannels.platform,
        (call) async => call.method == 'Clipboard.getData'
            ? {
                'text': ['مفتاح', 'بحيرة', 'نخيل', 'زمرد', 'سحاب'].join(' '),
              }
            : null,
      );
      addTearDown(
        () => messenger.setMockMethodCallHandler(SystemChannels.platform, null),
      );
      final editable = t.state<EditableTextState>(
        find.descendant(of: field, matching: find.byType(EditableText)),
      );
      await editable.pasteText(SelectionChangedCause.toolbar);
      await t.pumpAndSettle();
      expect(find.textContaining('قوية جدًا'), findsOneWidget);
      expect(
        find.bySemanticsLabel('قوة كلمة المرور · قوية جدًا'),
        findsOneWidget,
      );
      await t.enterText(field, '');
      await t.pumpAndSettle();
      expect(find.textContaining('لم تُدخل'), findsOneWidget);
      expect(t.takeException(), isNull);
    },
  );
}
