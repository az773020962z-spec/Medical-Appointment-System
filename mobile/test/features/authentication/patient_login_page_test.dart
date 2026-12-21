import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/features/authentication/domain/patient_auth_repository.dart';
import 'package:medical/features/authentication/presentation/patient_login_page.dart';

import 'fake_patient_auth_repository.dart';

void main() {
  const success = LoginSucceeded(accountId: 'test', fullName: 'تجريبي');
  final phone = find.byType(TextField).first;
  final password = find.byType(TextField).last;
  final button = find.byType(FilledButton);
  late FakePatientAuthRepository fake;
  late List<String> actions;

  Future<void> show(
    WidgetTester tester,
    Future<LoginResult> Function(String, String) handler, {
    String? message,
    double scale = 1,
    Size size = const Size(390, 884),
  }) async {
    await tester.binding.setSurfaceSize(size);
    addTearDown(() => tester.binding.setSurfaceSize(null));
    actions = [];
    fake = FakePatientAuthRepository(handler);
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => MediaQuery(
            data: MediaQuery.of(
              context,
            ).copyWith(textScaler: TextScaler.linear(scale)),
            child: PatientLoginPage(
              repository: fake,
              returnMessage: message,
              onBack: () => actions.add('back'),
              onGuest: () => actions.add('guest'),
              onHelp: () => actions.add('help'),
              onAuthenticated: () => actions.add('return'),
            ),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
  }

  Future<void> fill(WidgetTester tester, {String number = '700000001'}) async {
    await tester.enterText(phone, number);
    await tester.enterText(password, ' x ');
    await tester.pump();
  }

  Future<void> tapSubmit(WidgetTester tester) async {
    await tester.ensureVisible(button);
    await tester.tap(button);
    await tester.pump();
  }

  testWidgets('RTL, LTR phone, guest, back and help without authentication', (
    tester,
  ) async {
    await show(tester, (_, _) async => success);
    expect(Directionality.of(tester.element(phone)), TextDirection.rtl);
    expect(tester.widget<TextField>(phone).textDirection, TextDirection.ltr);
    expect(find.text('+967'), findsOneWidget);
    expect(find.text('إنشاء حساب'), findsNothing);
    expect(find.text('نسيت كلمة المرور؟'), findsNothing);
    await tester.tap(find.text('المتابعة كزائر'));
    await tester.tap(find.byType(BackButton));
    await tester.tap(find.text('المساعدة والسياسات'));
    expect(actions, ['guest', 'back', 'help']);
    expect(fake.calls, 0);
  });

  testWidgets(
    'local errors then international input, visibility and unchanged password',
    (tester) async {
      await show(tester, (number, secret) async {
        expect(number, '+12025550123');
        expect(secret, ' x ');
        return success;
      });
      await tapSubmit(tester);
      await tester.pumpAndSettle();
      expect(find.text('أدخل رقم الهاتف.'), findsOneWidget);
      expect(find.text('أدخل كلمة المرور.'), findsOneWidget);
      expect(fake.calls, 0);
      await fill(tester, number: '+12025550123');
      expect(find.text('+967'), findsNothing);
      expect(tester.widget<TextField>(password).obscureText, isTrue);
      await tester.tap(find.byTooltip('إظهار كلمة المرور'));
      await tester.pump();
      expect(tester.widget<TextField>(password).obscureText, isFalse);
      await tester.tap(find.byTooltip('إخفاء كلمة المرور'));
      await tester.pump();
      expect(tester.widget<TextField>(password).obscureText, isTrue);
      await tapSubmit(tester);
      await tester.pumpAndSettle();
      expect(actions, ['return']);
      expect(tester.widget<TextField>(password).controller!.text, isEmpty);
    },
  );

  testWidgets('pending request blocks duplicates, returns only on success', (
    tester,
  ) async {
    final pending = Completer<LoginResult>();
    await show(tester, (number, _) {
      expect(number, '+967700000001');
      return pending.future;
    }, message: 'العودة إلى حجزك');
    await fill(tester);
    await tapSubmit(tester);
    await tester.pump();
    expect(find.byType(CircularProgressIndicator), findsOneWidget);
    expect(tester.widget<FilledButton>(button).onPressed, isNull);
    await tapSubmit(tester);
    expect(fake.calls, 1);
    expect(actions, isEmpty);
    pending.complete(success);
    await tester.pumpAndSettle();
    expect(actions, ['return']);
  });

  testWidgets('401, 422, offline and timeout preserve booking through retry', (
    tester,
  ) async {
    final results = <LoginResult>[
      const LoginRejected(),
      LoginValidationFailed(
        phone: ['هاتف أول', 'هاتف ثان'],
        password: ['خطأ الحقل'],
      ),
      const LoginOffline(),
      const LoginTimedOut(),
      success,
    ];
    await show(
      tester,
      (_, _) async => results.removeAt(0),
      message: 'العودة للحجز',
    );
    await fill(tester);
    for (final message in [
      'تعذّر تسجيل الدخول بهذه البيانات.',
      'هاتف أول\nهاتف ثان',
      'تعذّر الاتصال بالشبكة',
      'انتهت مهلة الاتصال',
    ]) {
      await tapSubmit(tester);
      await tester.pumpAndSettle();
      expect(find.textContaining(message), findsOneWidget);
      if (fake.calls == 2) {
        expect(find.text('خطأ الحقل'), findsOneWidget);
        expect(find.text('تعذّر تسجيل الدخول بهذه البيانات.'), findsNothing);
      }
      expect(find.text('العودة للحجز'), findsOneWidget);
      expect(actions, isEmpty);
    }
    await tapSubmit(tester);
    await tester.pumpAndSettle();
    expect(actions, ['return']);
  });

  testWidgets('429 locks submit only for a supplied Retry-After', (
    tester,
  ) async {
    await show(
      tester,
      (_, _) async => fake.calls == 1
          ? const LoginRateLimited(retryAfter: Duration(seconds: 5))
          : const LoginRateLimited(),
    );
    await fill(tester);
    await tapSubmit(tester);
    await tester.pumpAndSettle();
    expect(find.textContaining('5 ثانية'), findsOneWidget);
    expect(tester.widget<FilledButton>(button).onPressed, isNull);
    await tester.pump(const Duration(seconds: 5));
    await tapSubmit(tester);
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
    expect(find.textContaining('5 ثانية'), findsNothing);
    expect(tester.widget<FilledButton>(button).onPressed, isNotNull);
    expect(actions, isEmpty);
  });

  testWidgets(
    'small screen, keyboard and large text allow scrolling to submit',
    (tester) async {
      await show(
        tester,
        (_, _) async => const LoginRejected(),
        size: const Size(320, 568),
        scale: 2,
      );
      tester.view.viewInsets = const FakeViewPadding(bottom: 200);
      addTearDown(tester.view.resetViewInsets);
      await tester.pumpAndSettle();
      await tester.ensureVisible(button);
      await tester.pumpAndSettle();
      expect(button.hitTestable(), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );
}
