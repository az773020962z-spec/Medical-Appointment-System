import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/core/storage/session_token_store.dart';
import 'package:medical/features/authentication/data/api_patient_auth_repository.dart';
import 'package:medical/features/authentication/presentation/patient_login_page.dart';

class _Store implements SessionTokenStore {
  String? value;
  @override
  Future<String?> read() async => value;
  @override
  Future<void> save(String token) async {
    value = token;
  }

  @override
  Future<void> clear() async {
    value = null;
  }
}

void main() {
  const user = {
    'id': '00000000-0000-4000-8000-000000000001',
    'full_name': 'Test',
  };
  LoginResponse reply(int status, Map<String, Object> data) => (
    status: status,
    headers: const <String, String>{},
    body: jsonEncode(data),
  );
  final created = reply(201, {
    'success': true,
    'data': {'user': user},
  });
  final success = reply(200, {
    'success': true,
    'message': 'ok',
    'data': {
      'user': user,
      'token_type': 'Bearer',
      'access_token': 'EXAMPLE_ONLY',
    },
  });
  late _Store store;
  late List<String> paths;
  late List<String> actions;
  late Future<LoginResponse> Function(String) respond;
  setUp(() {
    store = _Store();
    paths = [];
    actions = [];
    respond = (path) async => path.endsWith('register') ? created : success;
  });
  Future<void> show(WidgetTester tester) async {
    final repo = ApiPatientAuthRepository((
      method,
      path, {
      required headers,
      required body,
    }) async {
      paths.add(path);
      expect(jsonDecode(body)['phone'], '+967700000001');
      return respond(path);
    }, store);
    await tester.pumpWidget(
      MaterialApp(
        home: PatientLoginPage(
          repository: repo,
          returnMessage: 'العودة للحجز',
          onAuthenticated: () => actions.add('resume'),
          onGuest: () => actions.add('guest'),
          onBack: () {},
          onHelp: () {},
        ),
      ),
    );
    final tab = find.text('إنشاء حساب');
    await tester.ensureVisible(tab);
    await tester.tap(tab);
    await tester.pumpAndSettle();
  }

  Future<void> fill(WidgetTester tester) async {
    final fields = find.byType(TextField);
    expect(fields, findsNWidgets(4));
    for (final (index, value) in [
      ' Test ',
      '700000001',
      ' Synthetic-12345 ',
      ' Synthetic-12345 ',
    ].indexed) {
      await tester.enterText(fields.at(index), value);
    }
  }

  Future<void> submit(WidgetTester tester) async {
    final button = find.byType(FilledButton);
    await tester.ensureVisible(button);
    await tester.tap(button);
    await tester.pump();
  }

  testWidgets('RTL form validates locally and guest needs no session', (
    tester,
  ) async {
    await show(tester);
    expect(find.text('إنشاء حساب جديد'), findsOneWidget);
    expect(
      Directionality.of(tester.element(find.byType(TextField).first)),
      TextDirection.rtl,
    );
    await submit(tester);
    await tester.pumpAndSettle();
    expect(find.textContaining('أعد إدخال كلمة المرور نفسها'), findsOneWidget);
    final guest = find.text('المتابعة كزائر');
    await tester.ensureVisible(guest);
    await tester.tap(guest);
    expect(actions, ['guest']);
    expect(paths, isEmpty);
  });
  testWidgets('busy blocks duplicate submit and success resumes once', (
    tester,
  ) async {
    final pending = Completer<LoginResponse>();
    respond = (path) async =>
        path.endsWith('register') ? pending.future : success;
    await show(tester);
    await fill(tester);
    await submit(tester);
    expect(
      tester.widget<FilledButton>(find.byType(FilledButton)).onPressed,
      isNull,
    );
    expect(actions, isEmpty);
    pending.complete(created);
    await tester.pumpAndSettle();
    expect(actions, ['resume']);
    expect(store.value, 'EXAMPLE_ONLY');
    expect(paths, ['/api/v1/auth/register', '/api/v1/auth/login']);
  });
  testWidgets(
    'creation survives failed automatic login and retry only logs in',
    (tester) async {
      respond = (path) async {
        if (path.endsWith('register')) return created;
        if (paths.length == 2) throw TimeoutException('test');
        return success;
      };
      await show(tester);
      await fill(tester);
      await submit(tester);
      await tester.pumpAndSettle();
      expect(find.textContaining('تم إنشاء الحساب'), findsOneWidget);
      expect(find.text('إنشاء حساب'), findsNothing);
      expect(find.text('العودة للحجز'), findsOneWidget);
      expect(actions, isEmpty);
      expect(find.byType(TextField), findsNWidgets(2));
      expect(
        tester.widget<TextField>(find.byType(TextField).last).controller!.text,
        isEmpty,
      );
      await tester.enterText(find.byType(TextField).first, '700000001');
      await tester.enterText(find.byType(TextField).last, ' Synthetic-12345 ');
      await submit(tester);
      await tester.pumpAndSettle();
      expect(actions, ['resume']);
      expect(paths, [
        '/api/v1/auth/register',
        '/api/v1/auth/login',
        '/api/v1/auth/login',
      ]);
    },
  );

  testWidgets(
    'small screen and keyboard keep submit reachable and show conflict',
    (tester) async {
      tester.view.physicalSize = const Size(320, 568);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      respond = (_) async => reply(409, {
        'success': false,
        'error_code': 'PHONE_ALREADY_REGISTERED',
        'errors': <String, Object>{},
      });
      await show(tester);
      await fill(tester);
      tester.view.viewInsets = const FakeViewPadding(bottom: 200);
      addTearDown(tester.view.resetViewInsets);
      await tester.pumpAndSettle();
      await submit(tester);
      await tester.pumpAndSettle();
      expect(find.text('رقم الهاتف مسجل مسبقًا.'), findsOneWidget);
      expect(paths, ['/api/v1/auth/register']);
      expect(tester.takeException(), isNull);
    },
  );
}
