import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart' hide fail;
import 'package:medical/app/patient_session_entry.dart';
import 'package:medical/features/authentication/data/api_patient_auth_repository.dart';
import 'package:medical/features/authentication/presentation/patient_login_page.dart';
import 'package:medical/features/profile/data/http_password_repository.dart';
import 'package:medical/features/profile/data/http_profile_repository.dart';
import '../features/profile/http_profile_test.dart'
    show Store, Wire, user, ok, fail;

void main() {
  late Store store;
  late Wire wire;
  LoginResponse success(Map<String, Object> data) => (
    status: 200,
    headers: const <String, String>{},
    body: jsonEncode({'success': true, 'message': 'ok', 'data': data}),
  );
  setUp(() {
    store = Store();
    wire = Wire();
  });
  Future<void> start(WidgetTester t) async {
    await t.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: PatientSessionEntry(
            repository: ApiPatientAuthRepository(wire.send, store),
            accountServices: () => (
              profile: HttpProfileRepository(wire.send, store),
              password: HttpPasswordRepository(wire.send, store),
            ),
          ),
        ),
      ),
    );
    await t.pumpAndSettle();
  }

  Future<void> press(WidgetTester t, Finder button) async {
    await t.ensureVisible(button);
    await t.pumpAndSettle();
    await t.tap(button);
    await t.pumpAndSettle();
  }

  Future<void> open(WidgetTester t, {LoginResponse? response}) async {
    wire.replies.addAll([
      success({'user': user}),
      response ??
          ok({
            'user': {...user, 'phone': '+12025550123'},
          }),
    ]);
    await start(t);
    await press(t, find.text('حسابي'));
  }

  testWidgets('guest does not open profile or login', (t) async {
    store.value = null;
    await start(t);
    expect(find.text('حسابي'), findsNothing);
    expect(find.byType(PatientLoginPage), findsNothing);
    expect(wire.calls, isEmpty);
  });
  testWidgets(
    'expired profile opens login without claiming a password change',
    (t) async {
      await open(t, response: fail(401, 'UNAUTHENTICATED'));
      expect(store.value, isNull);
      expect(find.byType(PatientLoginPage), findsOneWidget);
      expect(find.textContaining('انتهت الجلسة'), findsOneWidget);
    },
  );
  testWidgets('profile logout uses the active session once', (t) async {
    await open(t);
    wire.replies.add(success({}));
    await press(t, find.text('تسجيل الخروج').hitTestable());
    expect(wire.calls.last.$2, '/api/v1/auth/logout');
    expect(store.value, isNull);
    expect(find.text('حسابي'), findsNothing);
    expect(find.byType(PatientLoginPage), findsNothing);
  });
  testWidgets('save only name, block competing changes, then return to login', (
    t,
  ) async {
    await open(t);
    await press(t, find.text('تعديل'));
    final fields = find.byType(TextField);
    expect(t.widget<TextField>(fields.at(1)).readOnly, isTrue);
    await t.enterText(fields.first, '  جديد  ');
    wire.replies.add(
      ok({
        'user': {...user, 'full_name': 'جديد'},
      }),
    );
    await press(t, find.text('حفظ التغييرات'));
    expect(jsonDecode(wire.calls.last.$3), {'full_name': 'جديد'});
    expect(find.text('+12025550123'), findsOneWidget);
    expect(find.text('تم حفظ التغييرات بنجاح'), findsOneWidget);
    for (var i = 2; i < 5; i++) {
      await t.enterText(fields.at(i), i == 2 ? 'x' : 'س' * 16);
    }
    final pending = Completer<LoginResponse>();
    wire.replies.add(pending.future);
    await press(t, find.widgetWithText(FilledButton, 'تغيير كلمة المرور'));
    expect(
      t
          .widget<FilledButton>(
            find.widgetWithText(FilledButton, 'حفظ التغييرات'),
          )
          .onPressed,
      isNull,
    );
    expect(
      t
          .widget<TextButton>(find.widgetWithText(TextButton, 'تسجيل الخروج'))
          .onPressed,
      isNull,
    );
    pending.complete(ok({'reauthentication_required': true}));
    await t.pumpAndSettle();
    expect(store.value, isNull);
    expect(find.byType(PatientLoginPage), findsOneWidget);
    expect(find.textContaining('بالكلمة الجديدة'), findsOneWidget);
    expect(wire.calls.map((c) => c.$2), [
      '/api/v1/auth/me',
      '/api/v1/auth/me?include=phone',
      '/api/v1/auth/profile',
      '/api/v1/auth/change-password',
    ]);
  });
}
