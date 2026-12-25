import 'patient_auth_repository.dart';

abstract interface class PatientRegistrationRepository {
  /// Accepts validated values with the phone already in international format.
  Future<RegistrationResult> registerAndLogin({
    required String fullName,
    required String phone,
    required String password,
    required String confirmation,
  });
}

sealed class RegistrationResult {
  const RegistrationResult();
}

/// The account exists. Only login may be retried, even on a transport failure.
final class AccountCreated extends RegistrationResult {
  const AccountCreated(this.loginResult);
  final LoginResult? loginResult;
}

final class PhoneAlreadyRegistered extends RegistrationResult {
  const PhoneAlreadyRegistered();
}

final class RegistrationInvalid extends RegistrationResult {
  const RegistrationInvalid(this.fields);
  final Map<String, List<String>> fields;
}

final class RegistrationLimited extends RegistrationResult {
  const RegistrationLimited(this.retryAfter);
  final Duration? retryAfter;
}

/// No reliable confirmation. Never resubmit automatically.
final class RegistrationUnconfirmed extends RegistrationResult {
  const RegistrationUnconfirmed();
}
