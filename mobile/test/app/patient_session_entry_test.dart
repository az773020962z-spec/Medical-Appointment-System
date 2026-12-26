import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/app/app.dart';
import 'package:medical/core/storage/session_token_store.dart';
import 'package:medical/features/authentication/data/api_patient_auth_repository.dart';
import 'package:medical/features/authentication/domain/patient_auth_repository.dart';
import 'package:medical/features/authentication/presentation/patient_login_page.dart';

class _Store implements SessionTokenStore {
  String? value;
  bool failClear = false;
  bool failRead = false;
  @override
  Future<String?> read() async {
    if (failRead) throw Exception('read');
    return value;
  }

  @override
  Future<void> save(String token) async {
    expect(value, isNull);
    value = token;
  }

  @override
  Future<void> clear() async {
    if (failClear) throw Exception('clear');
    value = null;
  }
}

LoginResponse _reply(int status, Map<String, Object> data) =>
    (status: status, headers: const <String, String>{}, body: jsonEncode(data));
final _user = {
  'id': '00000000-0000-4000-8000-000000000001',
  'full_name': 'اختبار',
};
final _me = _reply(200, {
  'success': true,
  'message': 'ok',
  'data': {'user': _user},
});
final _login = _reply(200, {
  'success': true,
  'message': 'ok',
  'data': {
    'token_type': 'Bearer',
    'access_token': 'EXAMPLE_ONLY',
    'user': _user,
  },
});
final _expired = _reply(401, {
  'success': false,
  'error_code': 'UNAUTHENTICATED',
  'message': 'expired',
  'errors': <String, Object>{},
});
final _logout = _reply(200, {
  'success': true,
  'message': 'ok',
  'data': <String, Object>{},
});

void main() {
  late _Store store;
  late List<String> calls;
  late Future<LoginResponse> Function() answer;
  late ApiPatientAuthRepository repository;
  setUp(() {
    store = _Store();
    calls = [];
    answer = () async => _me;
    repository = ApiPatientAuthRepository((
      method,
      path, {
      required headers,
      required body,
    }) async {
      calls.add('$method $path');
      if (path.endsWith('/login')) {
        expect(headers.containsKey('Authorization'), isFalse);
        return _login;
      }
      expect(headers['Authorization'], 'Bearer EXAMPLE_ONLY');
      expect(body, isEmpty);
      return answer();
    }, store);
  });

  Future<void> start(WidgetTester tester) async {
    await tester.pumpWidget(
      MyApp(sessions: repository, checkConnection: () async => true),
    );
    await tester.pumpAndSettle();
    expect(find.byType(PatientLoginPage), findsNothing);
  }

  Future<void> open(WidgetTester tester) async {
    await start(tester);
    expect(calls, isEmpty);
    await tester.tap(find.text('تسجيل الدخول'));
    await tester.pumpAndSettle();
  }

  test(
    'R03 no login request can replace an existing or unreadable session',
    () async {
      store.value = 'EXAMPLE_ONLY';
      for (final fail in [false, true]) {
        store.failRead = fail;
        await expectLater(
          repository.login(phone: '+12025550123', password: 'x'),
          throwsException,
        );
        expect(store.value, 'EXAMPLE_ONLY');
        expect(calls, isEmpty);
      }
      expect(await repository.verifySession(), SessionStatus.unavailable);
      expect(store.value, 'EXAMPLE_ONLY');
    },
  );

  test('R03 uncertain Me preserves the session and denies access', () async {
    store.value = 'EXAMPLE_ONLY';
    for (final reply in [
      _reply(401, {
        'success': false,
        'message': 'error',
        'error_code': 'INVALID_CREDENTIALS',
        'errors': <String, Object>{},
      }),
      _reply(200, {
        'success': true,
        'message': 'ok',
        'data': <String, Object>{},
      }),
      _reply(500, {'success': false}),
      (status: 200, headers: const <String, String>{}, body: 'not JSON'),
    ]) {
      answer = () async => reply;
      expect(await repository.verifySession(), SessionStatus.unavailable);
      expect(store.value, 'EXAMPLE_ONLY');
    }
    answer = () async => throw TimeoutException('test');
    expect(await repository.verifySession(), SessionStatus.unavailable);
    expect(store.value, 'EXAMPLE_ONLY');
    answer = () async => _expired;
    store.failClear = true;
    expect(await repository.verifySession(), SessionStatus.unavailable);
    expect(store.value, 'EXAMPLE_ONLY');
  });

  testWidgets('guest leaves direct login without authentication', (
    tester,
  ) async {
    await open(tester);
    await tester.tap(find.text('المتابعة كزائر'));
    await tester.pumpAndSettle();
    expect(calls, isEmpty);
    expect(find.text('تم تسجيل الدخول.'), findsNothing);
    expect(find.text('تسجيل الدخول'), findsOneWidget);
  });

  testWidgets('verification retry resumes only after Me succeeds', (
    tester,
  ) async {
    store.value = 'EXAMPLE_ONLY';
    answer = () async => throw TimeoutException('test');
    await start(tester);
    expect(find.text('تم تسجيل الدخول.'), findsNothing);
    answer = () async => _me;
    await tester.tap(find.text('إعادة التحقق'));
    await tester.pumpAndSettle();
    expect(find.text('تم تسجيل الدخول.'), findsOneWidget);
    expect(calls, ['GET /api/v1/auth/me', 'GET /api/v1/auth/me']);
  });

  testWidgets('missing configuration keeps connection available', (
    tester,
  ) async {
    await tester.pumpWidget(MyApp(checkConnection: () async => true));
    expect(find.text('خدمة تسجيل الدخول غير مهيأة حاليًا.'), findsOneWidget);
    await tester.tap(find.text('اتصال المركز'));
    await tester.pumpAndSettle();
    expect(find.text('خادم المركز متصل'), findsOneWidget);
  });

  testWidgets('direct entry authenticates then explicitly ends the session', (
    tester,
  ) async {
    await open(tester);
    expect(find.byType(PatientLoginPage), findsOneWidget);
    await tester.enterText(find.byType(TextField).first, '700000001');
    await tester.enterText(find.byType(TextField).last, 'x');
    final button = find.byType(FilledButton);
    await tester.ensureVisible(button);
    await tester.tap(button);
    await tester.pumpAndSettle();
    expect(store.value, 'EXAMPLE_ONLY');
    expect(find.text('تم تسجيل الدخول.'), findsOneWidget);
    answer = () async => _logout;
    await tester.tap(find.text('تسجيل الخروج'));
    await tester.pumpAndSettle();
    expect(store.value, isNull);
    expect(calls, ['POST /api/v1/auth/login', 'POST /api/v1/auth/logout']);
    expect(find.text('تسجيل الدخول'), findsOneWidget);
    expect(find.text('اتصال المركز'), findsOneWidget);
  });

  testWidgets('valid session resumes via Me without a second login', (
    tester,
  ) async {
    store.value = 'EXAMPLE_ONLY';
    await start(tester);
    expect(calls, ['GET /api/v1/auth/me']);
    expect(find.text('تم تسجيل الدخول.'), findsOneWidget);
    expect(find.byType(PatientLoginPage), findsNothing);
    expect(store.value, 'EXAMPLE_ONLY');
  });

  testWidgets('only confirmed expiry clears the token before showing APP-02', (
    tester,
  ) async {
    store.value = 'EXAMPLE_ONLY';
    answer = () async => _expired;
    await start(tester);
    expect(store.value, isNull);
    expect(find.text('تسجيل الدخول'), findsOneWidget);
    await tester.tap(find.text('تسجيل الدخول'));
    await tester.pumpAndSettle();
    expect(find.byType(PatientLoginPage), findsOneWidget);
    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(find.text('تسجيل الدخول'), findsOneWidget);
    expect(calls, ['GET /api/v1/auth/me']);
  });

  testWidgets(
    'offline verification preserves session until explicit local logout',
    (tester) async {
      store.value = 'EXAMPLE_ONLY';
      answer = () async => throw const SocketException('offline');
      await start(tester);
      expect(find.byType(PatientLoginPage), findsNothing);
      expect(find.text('إعادة التحقق'), findsOneWidget);
      expect(store.value, 'EXAMPLE_ONLY');
      await tester.tap(find.text('تسجيل الخروج'));
      await tester.pumpAndSettle();
      expect(find.textContaining('لم يتأكد إبطال'), findsOneWidget);
      expect(store.value, isNull);
      expect(calls, ['GET /api/v1/auth/me', 'POST /api/v1/auth/logout']);
    },
  );

  testWidgets('failed cleanup blocks login and allows retry', (tester) async {
    store.value = 'EXAMPLE_ONLY';
    await start(tester);
    answer = () async => _logout;
    store.failClear = true;
    await tester.tap(find.text('تسجيل الخروج'));
    await tester.pumpAndSettle();
    expect(find.textContaining('تعذّر تأكيد حذف'), findsOneWidget);
    expect(find.text('تسجيل الدخول'), findsNothing);
    store.failClear = false;
    await tester.tap(find.text('تسجيل الخروج'));
    await tester.pumpAndSettle();
    expect(store.value, isNull);
  });

  testWidgets('late verification does not cover the connection page', (
    tester,
  ) async {
    store.value = 'EXAMPLE_ONLY';
    final pending = Completer<LoginResponse>();
    answer = () => pending.future;
    await tester.pumpWidget(
      MyApp(sessions: repository, checkConnection: () async => true),
    );
    expect(find.text('جارٍ التحقق من الجلسة'), findsOneWidget);
    await tester.tap(find.text('اتصال المركز'));
    await tester.pump();
    pending.complete(_expired);
    await tester.pumpAndSettle();
    expect(find.text('خادم المركز متصل'), findsOneWidget);
    expect(find.byType(PatientLoginPage), findsNothing);
  });
}
