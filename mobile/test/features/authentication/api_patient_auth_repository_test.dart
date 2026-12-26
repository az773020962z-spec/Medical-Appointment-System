import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/core/storage/session_token_store.dart';
import 'package:medical/features/authentication/data/api_patient_auth_repository.dart';
import 'package:medical/features/authentication/domain/patient_auth_repository.dart';
import 'package:medical/features/authentication/presentation/patient_login_page.dart';

class _TestStore implements SessionTokenStore {
  @override
  Future<String?> read() async => null;

  int writes = 0;
  Future<void> Function(String) onSave = (_) async {};
  @override
  Future<void> save(String token) {
    writes++;
    return onSave(token);
  }

  @override
  Future<void> clear() => fail('Login must not clear an existing session');
}

const _id = '00000000-0000-4000-8000-000000000001';
const _phone = '+12025550123';
const _password = ' س ';
LoginResponse _success({
  Object? token = 'EXAMPLE_ONLY',
  Object? id = _id,
  String type = 'Bearer',
  Object? name = 'حساب تجريبي',
}) => (
  status: 200,
  headers: const <String, String>{},
  body: jsonEncode({
    'success': true,
    'message': 'تم تسجيل الدخول.',
    'data': {
      'token_type': type,
      'access_token': token,
      'user': {'id': id, 'full_name': name},
    },
  }),
);

LoginResponse _failure(
  int status,
  String code, {
  Map<String, dynamic> errors = const {},
  Map<String, String> headers = const {},
}) => (
  status: status,
  headers: headers,
  body: jsonEncode({
    'success': false,
    'message': 'خطأ',
    'error_code': code,
    'errors': errors,
  }),
);

void main() {
  late _TestStore store;
  setUp(() => store = _TestStore());

  Future<LoginResult> login(LoginResponse response) => ApiPatientAuthRepository(
    (method, path, {required headers, required body}) async {
      expect(method, 'POST');
      expect(path, '/api/v1/auth/login');
      expect(headers, {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      });
      expect(jsonDecode(body), {'phone': _phone, 'password': _password});
      return response;
    },
    store,
  ).login(phone: _phone, password: _password);

  test('posts unchanged JSON and saves the bearer token once', () async {
    store.onSave = (token) async => expect(token, 'EXAMPLE_ONLY');
    final result = await login(_success()) as LoginSucceeded;
    expect(result.accountId, _id);
    expect(result.fullName, 'حساب تجريبي');
    expect(store.writes, 1);
  });

  test(
    '401 and 422 preserve the distinction and separate message lists',
    () async {
      expect(
        await login(_failure(401, 'INVALID_CREDENTIALS')),
        isA<LoginRejected>(),
      );
      final result =
          await login(
                _failure(
                  422,
                  'VALIDATION_FAILED',
                  errors: {
                    'phone': ['أ', 'ب'],
                    'password': ['ج'],
                  },
                ),
              )
              as LoginValidationFailed;
      expect(result.phone, ['أ', 'ب']);
      expect(result.password, ['ج']);
      final single =
          await login(
                _failure(
                  422,
                  'VALIDATION_FAILED',
                  errors: {
                    'phone': ['أ'],
                  },
                ),
              )
              as LoginValidationFailed;
      expect(single.password, isEmpty);
      expect(store.writes, 0);
    },
  );

  test(
    '429 reads seconds case-insensitively without a fallback delay',
    () async {
      for (final (value, expected) in [
        ('12', 12),
        ('0', 0),
        ('-1', null),
        ('bad', null),
        (null, null),
      ]) {
        final result =
            await login(
                  _failure(
                    429,
                    'TOO_MANY_ATTEMPTS',
                    headers: {'rEtRy-AfTeR': ?value},
                  ),
                )
                as LoginRateLimited;
        expect(result.retryAfter?.inSeconds, expected);
      }
      expect(store.writes, 0);
    },
  );

  test(
    'invalid responses and protected-session 401 cannot create a session',
    () async {
      for (final response in [
        _success(token: null),
        _success(token: ' '),
        _success(type: 'Basic'),
        _success(id: 123),
        _success(id: 'invalid'),
        _success(name: null),
        _failure(401, 'UNAUTHENTICATED'),
        _failure(200, 'INVALID_CREDENTIALS'),
        _failure(
          422,
          'VALIDATION_FAILED',
          errors: {
            'password': [42],
          },
        ),
        (status: 500, headers: const <String, String>{}, body: '<html>'),
        (status: 200, headers: const <String, String>{}, body: '{}'),
      ]) {
        await expectLater(login(response), throwsFormatException);
      }
      expect(store.writes, 0);
    },
  );

  test('transport errors are distinct from storage errors', () async {
    Future<LoginResult> failed(Exception error) => ApiPatientAuthRepository(
      (_, _, {required headers, required body}) async => throw error,
      store,
    ).login(phone: _phone, password: _password);
    expect(await failed(const SocketException('offline')), isA<LoginOffline>());
    expect(await failed(TimeoutException('timeout')), isA<LoginTimedOut>());
    expect(store.writes, 0);
    store.onSave = (_) async => throw TimeoutException('storage');
    await expectLater(login(_success()), throwsA(isA<TimeoutException>()));
  });

  testWidgets(
    'booking resumes only after a successful write, including a failed first attempt',
    (tester) async {
      final saved = Completer<void>();
      store.onSave = (_) async {
        if (store.writes == 1) throw Exception('synthetic write failure');
        await saved.future;
      };
      final repository = ApiPatientAuthRepository((
        _,
        _, {
        required headers,
        required body,
      }) async {
        expect(jsonDecode(body)['phone'], '+967700000001');
        return _success();
      }, store);
      await tester.pumpWidget(
        MaterialApp(
          home: Builder(
            builder: (context) => Scaffold(
              body: TextButton(
                child: const Text('الحجز'),
                onPressed: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute<void>(
                      builder: (route) => PatientLoginPage(
                        repository: repository,
                        returnMessage: 'العودة إلى الحجز',
                        onAuthenticated: () => Navigator.pop(route),
                        onBack: () => Navigator.pop(route),
                        onGuest: () {},
                        onHelp: () {},
                      ),
                    ),
                  );
                },
              ),
            ),
          ),
        ),
      );
      await tester.tap(find.text('الحجز'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField).first, '700000001');
      await tester.enterText(find.byType(TextField).last, _password);
      final button = find.byType(FilledButton);
      await tester.ensureVisible(button);
      await tester.tap(button);
      await tester.pumpAndSettle();
      expect(find.text('تعذّر تسجيل الدخول. حاول مرة أخرى.'), findsOneWidget);
      expect(
        ModalRoute.of(tester.element(button))!.popDisposition,
        RoutePopDisposition.pop,
      );
      expect(find.text('الحجز'), findsNothing);
      await tester.ensureVisible(button);
      await tester.tap(button);
      await tester.pump();
      await tester.pump();
      expect(store.writes, 2);
      expect(find.byType(CircularProgressIndicator), findsOneWidget);
      expect(find.text('الحجز'), findsNothing);
      saved.complete();
      await tester.pumpAndSettle();
      expect(find.text('الحجز'), findsOneWidget);
      expect(find.byType(PatientLoginPage), findsNothing);
    },
  );

  for (final systemBack in [false, true]) {
    testWidgets(
      'R01 blocks ${systemBack ? "system" : "toolbar"} back during request and storage',
      (tester) async {
        final response = Completer<LoginResponse>();
        final saved = Completer<void>();
        store.onSave = (_) => saved.future;
        final repository = ApiPatientAuthRepository(
          (_, _, {required headers, required body}) => response.future,
          store,
        );
        var authenticated = 0;
        var backCalls = 0;
        await tester.pumpWidget(
          MaterialApp(
            home: Builder(
              builder: (context) => Scaffold(
                body: TextButton(
                  onPressed: () => Navigator.push(
                    context,
                    MaterialPageRoute<void>(
                      builder: (route) => PatientLoginPage(
                        repository: repository,
                        onAuthenticated: () {
                          authenticated++;
                          Navigator.pop(route);
                        },
                        onBack: () {
                          backCalls++;
                          Navigator.pop(route);
                        },
                        onGuest: () {},
                        onHelp: () {},
                      ),
                    ),
                  ),
                  child: const Text('الحجز'),
                ),
              ),
            ),
          ),
        );
        await tester.tap(find.text('الحجز'));
        await tester.pumpAndSettle();
        await tester.enterText(find.byType(TextField).first, _phone);
        await tester.enterText(find.byType(TextField).last, _password);
        final button = find.byType(FilledButton);
        await tester.ensureVisible(button);
        await tester.tap(button);
        await tester.pump();
        await tester.pump();

        Future<void> attemptBack() async {
          if (systemBack) {
            await tester.binding.handlePopRoute();
          } else {
            final back = find.byType(BackButton);
            await tester.ensureVisible(back);
            await tester.pump();
            await tester.tap(back);
          }
          await tester.pump();
          await tester.pump(const Duration(milliseconds: 400));
          expect(backCalls, 0);
          expect(authenticated, 0);
          expect(find.byType(PatientLoginPage), findsOneWidget);
          expect(find.text('الحجز'), findsNothing);
        }

        await attemptBack();
        expect(store.writes, 0);
        response.complete(_success());
        await tester.pump();
        expect(store.writes, 1);
        await attemptBack();
        saved.complete();
        await tester.pumpAndSettle();
        expect(authenticated, 1);
        expect(find.text('الحجز'), findsOneWidget);
        expect(store.writes, 1);
      },
    );
  }
}
