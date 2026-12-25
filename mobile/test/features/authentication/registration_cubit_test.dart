import 'dart:async';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/features/authentication/domain/patient_auth_repository.dart';
import 'package:medical/features/authentication/domain/patient_registration_repository.dart';
import 'package:medical/features/authentication/presentation/registration_cubit.dart';
import 'package:medical/features/authentication/presentation/registration_state.dart';

class FakeRegistration implements PatientRegistrationRepository {
  int calls = 0;
  Future<RegistrationResult> answer = Future.value(
    const AccountCreated(LoginTimedOut()),
  );
  @override
  Future<RegistrationResult> registerAndLogin({
    required String fullName,
    required String phone,
    required String password,
    required String confirmation,
  }) {
    calls++;
    expect(fullName, 'Test');
    expect(phone, '+967700000001');
    expect(password, ' Synthetic-12345 ');
    expect(confirmation, password);
    return answer;
  }
}

void main() {
  late FakeRegistration repo;
  late RegistrationCubit cubit;
  setUp(() {
    repo = FakeRegistration();
    cubit = RegistrationCubit(repo);
  });
  tearDown(() => cubit.close());
  Future<void> submit() => cubit.submit(
    name: ' Test ',
    phone: '700000001',
    password: ' Synthetic-12345 ',
    confirmation: ' Synthetic-12345 ',
  );
  test('invalid form never reaches registration', () async {
    await cubit.submit(
      name: ' ',
      phone: '123',
      password: 'x',
      confirmation: 'y',
    );
    expect(cubit.state.errors.length, 4);
    expect(repo.calls, 0);
  });
  test(
    'one request while busy and no new registration after creation',
    () async {
      final pending = Completer<RegistrationResult>();
      repo.answer = pending.future;
      final first = submit();
      await submit();
      expect(cubit.state.phase, RegistrationPhase.submitting);
      pending.complete(const AccountCreated(LoginTimedOut()));
      await first;
      await submit();
      expect(repo.calls, 1);
      expect(cubit.state.phase, RegistrationPhase.loginRequired);
    },
  );
  test('only successful login authenticates', () async {
    repo.answer = Future.value(
      const AccountCreated(LoginSucceeded(accountId: 'id', fullName: 'Test')),
    );
    await submit();
    expect(cubit.state.phase, RegistrationPhase.authenticated);
  });
  testWidgets('Retry-After blocks submission until expiry', (tester) async {
    repo.answer = Future.value(const RegistrationLimited(Duration(seconds: 3)));
    await submit();
    await submit();
    expect(repo.calls, 1);
    expect(cubit.state.waiting, isTrue);
    await tester.pump(const Duration(seconds: 3));
    expect(cubit.state.canSubmit, isTrue);
  });
  test('field errors and conflict do not start a session', () async {
    repo.answer = Future.value(const PhoneAlreadyRegistered());
    await submit();
    expect(cubit.state.errors, contains('phone'));
    repo.answer = Future.value(
      const RegistrationInvalid({
        'full_name': ['first', 'second'],
      }),
    );
    await submit();
    expect(cubit.state.errors['full_name'], 'first\nsecond');
    repo.answer = Future.value(const RegistrationUnconfirmed());
    await submit();
    expect(cubit.state.message, isNotNull);
    expect(repo.calls, 3);
  });

  testWidgets('limited automatic login never unlocks registration', (
    tester,
  ) async {
    repo.answer = Future.value(
      const AccountCreated(LoginRateLimited(retryAfter: Duration(seconds: 4))),
    );
    await submit();
    expect(cubit.state.waiting, isTrue);
    await tester.pump(const Duration(seconds: 4));
    expect(cubit.state.waiting, isFalse);
    await submit();
    expect(repo.calls, 1);
    expect(cubit.state.phase, RegistrationPhase.loginRequired);
  });
  test('whitespace alone does not satisfy Laravel required', () async {
    await cubit.submit(
      name: 'Test',
      phone: '700000001',
      password: ' ' * 15,
      confirmation: ' ' * 15,
    );
    expect(repo.calls, 0);
    expect(cubit.state.errors, contains('password'));
  });
}
