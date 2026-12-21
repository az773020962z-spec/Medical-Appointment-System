import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:medical/features/authentication/domain/patient_auth_repository.dart';

import 'fake_patient_auth_repository.dart';

void main() {
  const phone = '+12025550123';
  const password = ' x ';
  Future<LoginResult> login(PatientAuthRepository repository) =>
      repository.login(phone: phone, password: password);

  test(
    'passes international phone and password unchanged on each attempt',
    () async {
      final pending = Completer<LoginResult>();
      final fake = FakePatientAuthRepository((number, secret) async {
        expect(number, phone);
        expect(secret, password);
        return pending.future;
      });
      final first = login(fake);
      expect(fake.calls, 1);
      pending.complete(const LoginRejected());
      expect(await first, isA<LoginRejected>());
      await login(fake);
      expect(fake.calls, 2);
    },
  );

  test(
    'validation keeps independent immutable lists for both fields',
    () async {
      final messages = ['phone error', 'second error'];
      final failure = LoginValidationFailed(
        phone: messages,
        password: ['required'],
      );
      messages.clear();
      final result = await login(
        FakePatientAuthRepository((_, _) async => failure),
      );
      final errors = result as LoginValidationFailed;
      expect(errors.phone, ['phone error', 'second error']);
      expect(errors.password, ['required']);
      expect(() => errors.password.clear(), throwsUnsupportedError);
      expect(LoginValidationFailed(phone: ['invalid']).password, isEmpty);
    },
  );

  test('rate limit has no assumed delay when Retry-After is absent', () {
    expect(const LoginRateLimited().retryAfter, isNull);
    const delay = Duration(seconds: 12);
    expect(const LoginRateLimited(retryAfter: delay).retryAfter, delay);
  });

  test('fake can simulate offline, timeout and a successful retry', () async {
    final outcomes = <LoginResult>[
      const LoginOffline(),
      const LoginTimedOut(),
      const LoginSucceeded(accountId: 'test-account', fullName: 'حساب تجريبي'),
    ];
    final fake = FakePatientAuthRepository(
      (_, _) async => outcomes.removeAt(0),
    );
    expect(await login(fake), isA<LoginOffline>());
    expect(await login(fake), isA<LoginTimedOut>());
    final account = await login(fake) as LoginSucceeded;
    expect(account.accountId, 'test-account');
    expect(account.fullName, 'حساب تجريبي');
    expect(fake.calls, 3);
  });
}
