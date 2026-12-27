import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/app/app.dart';
import 'package:medical/app/patient_login_route.dart';
import 'package:medical/features/authentication/domain/patient_auth_repository.dart';

import '../features/authentication/fake_patient_auth_repository.dart';

void main() {
  for (final action in ['system', 'back', 'guest', 'success']) {
    testWidgets('login route: $action preserves the connection check', (
      tester,
    ) async {
      var checks = 0;
      var help = 0;
      final repository = FakePatientAuthRepository(
        (_, _) async =>
            const LoginSucceeded(accountId: 'test', fullName: 'حساب تجريبي'),
      );
      await tester.pumpWidget(
        MyApp(
          checkConnection: () async {
            checks++;
            return true;
          },
        ),
      );
      final connection = find.text('اتصال المركز');
      final result = openPatientLogin(
        tester.element(connection),
        repository: repository,
        onHelp: () => help++,
        returnMessage: 'العودة للحجز',
      );
      await tester.pumpAndSettle();
      expect(find.text('العودة للحجز'), findsOneWidget);
      final link = find.text('المساعدة والسياسات');
      await tester.ensureVisible(link);
      await tester.tap(link);
      expect(help, 1);
      switch (action) {
        case 'system':
          await tester.binding.handlePopRoute();
        case 'back':
          await tester.ensureVisible(find.byType(BackButton));
          await tester.tap(find.byType(BackButton));
        case 'guest':
          final guest = find.text('المتابعة كزائر');
          await tester.ensureVisible(guest);
          await tester.tap(guest);
        case 'success':
          await tester.enterText(find.byType(TextField).first, '+12025550123');
          await tester.enterText(find.byType(TextField).last, 'x');
          await tester.ensureVisible(find.byType(FilledButton));
          await tester.tap(find.byType(FilledButton));
      }
      await tester.pumpAndSettle();
      expect(connection, findsOneWidget);
      expect(await result, switch (action) {
        'success' => PatientLoginOutcome.authenticated,
        'guest' => PatientLoginOutcome.guest,
        _ => PatientLoginOutcome.cancelled,
      });
      expect(repository.calls, action == 'success' ? 1 : 0);
      expect(checks, 0);
      await tester.tap(connection);
      await tester.pumpAndSettle();
      expect(checks, 1);
      expect(find.text('خادم المركز متصل'), findsOneWidget);
    });
  }
}
