import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:medical/features/authentication/domain/patient_auth_repository.dart';
import 'package:medical/features/authentication/presentation/login_cubit.dart';
import 'package:medical/features/authentication/presentation/login_state.dart';

import 'fake_patient_auth_repository.dart';

void main() {
  const local = '700000001';
  const international = '+12025550123';
  const success = LoginSucceeded(accountId: 'test', fullName: 'حساب تجريبي');
  late FakePatientAuthRepository fake;

  LoginCubit create(Future<LoginResult> Function(String, String) handler) {
    fake = FakePatientAuthRepository(handler);
    final cubit = LoginCubit(fake);
    addTearDown(cubit.close);
    return cubit;
  }

  test(
    'emits loading once, rejects duplicate taps and completes on success',
    () async {
      final pending = Completer<LoginResult>();
      final cubit = create((phone, password) {
        expect(phone, '+967700000001');
        expect(password, ' x ');
        return pending.future;
      });
      expect(cubit.state, isA<LoginInitial>());
      final states = cubit.stream.toList();
      final request = cubit.submit(phone: local, password: ' x ');
      expect(cubit.state, isA<LoginSubmitting>());
      await cubit.submit(phone: '', password: '');
      await cubit.submit(phone: international, password: 'x');
      expect(fake.calls, 1);
      expect(cubit.state, isA<LoginSubmitting>());
      pending.complete(success);
      await request;
      await cubit.close();
      expect(await states, [
        isA<LoginSubmitting>(),
        isA<LoginCompleted>().having((s) => s.result, 'result', same(success)),
      ]);
    },
  );

  test(
    'international input keeps its prefix and accepts short passwords',
    () async {
      final numbers = <String>[];
      final cubit = create((phone, password) async {
        numbers.add(phone);
        expect(password, 'x');
        return const LoginRejected();
      });
      const inputs = [
        international,
        '+967700000001',
        '+12',
        '+123456789012345',
      ];
      for (final number in inputs) {
        await cubit.submit(phone: number, password: 'x');
      }
      expect(numbers, inputs);
    },
  );

  test(
    'missing fields and blank passwords never reach the repository',
    () async {
      final cubit = create((_, _) async => success);
      for (final blank in ['', '  ', '\t\n']) {
        await cubit.submit(phone: '', password: blank);
        final errors = cubit.state as LoginInvalidInput;
        expect(errors.phone, PhoneError.required);
        expect(errors.password, PasswordError.required);
      }
      expect(fake.calls, 0);
    },
  );

  test('rejects malformed phones before submission', () async {
    final cubit = create((_, _) async => success);
    for (final number in [
      '+',
      '+1',
      '+012',
      '+1234567890123456',
      '70a0',
      '+12\n',
    ]) {
      await cubit.submit(phone: number, password: 'x');
      final errors = cubit.state as LoginInvalidInput;
      expect(errors.phone, PhoneError.invalid);
      expect(errors.password, isNull);
    }
    expect(fake.calls, 0);
  });

  test('counts Unicode code points at 255 and allows correction', () async {
    final limit = '🌱' * 255;
    final cubit = create((_, password) async {
      expect(password, limit);
      return success;
    });
    await cubit.submit(phone: local, password: '${limit}x');
    expect((cubit.state as LoginInvalidInput).password, PasswordError.tooLong);
    expect(fake.calls, 0);
    await cubit.submit(phone: local, password: limit);
    expect(fake.calls, 1);
    expect((cubit.state as LoginCompleted).result, same(success));
  });

  test(
    'preserves 401, 422 field lists, 429 delays, offline and timeout on retries',
    () async {
      final results = <LoginResult>[
        const LoginRejected(),
        LoginValidationFailed(phone: ['a', 'b'], password: ['c']),
        const LoginRateLimited(),
        const LoginOffline(),
        const LoginTimedOut(),
        success,
      ];
      var index = 0;
      final cubit = create((_, _) async => results[index++]);
      for (final result in results) {
        await cubit.submit(phone: local, password: 'x');
        expect((cubit.state as LoginCompleted).result, same(result));
      }
      expect(fake.calls, results.length);
    },
  );

  test('forwards Retry-After without inventing a fixed delay', () async {
    const delay = Duration(seconds: 42);
    final cubit = create(
      (_, _) async => const LoginRateLimited(retryAfter: delay),
    );
    await cubit.submit(phone: local, password: 'x');
    final result = (cubit.state as LoginCompleted).result as LoginRateLimited;
    expect(result.retryAfter, delay);
  });

  test('repository exception ends loading and allows retry', () async {
    final cubit = create((_, _) async {
      if (fake.calls == 1) throw Exception('synthetic');
      return success;
    });
    await cubit.submit(phone: local, password: 'x');
    expect(cubit.state, isA<LoginUnexpectedFailure>());
    await cubit.submit(phone: local, password: 'x');
    expect((cubit.state as LoginCompleted).result, same(success));
  });

  test('late response after close does not emit a new state', () async {
    final pending = Completer<LoginResult>();
    final cubit = create((_, _) => pending.future);
    final states = cubit.stream.toList();
    final request = cubit.submit(phone: local, password: 'x');
    await cubit.close();
    pending.complete(success);
    await request;
    expect(await states, [isA<LoginSubmitting>()]);
  });
}
