import '../domain/patient_auth_repository.dart';

sealed class LoginState {
  const LoginState();
}

final class LoginInitial extends LoginState {
  const LoginInitial();
}

enum PhoneError { required, invalid }

enum PasswordError { required, tooLong }

/// Local input errors. Server field errors arrive through LoginCompleted.
final class LoginInvalidInput extends LoginState {
  const LoginInvalidInput({this.phone, this.password})
    : assert(phone != null || password != null);

  final PhoneError? phone;
  final PasswordError? password;
}

final class LoginSubmitting extends LoginState {
  const LoginSubmitting();
}

/// Completion includes rejection, field errors and transport failures.
final class LoginCompleted extends LoginState {
  const LoginCompleted(this.result);

  final LoginResult result;
}

/// An unexpected repository exception must not expose its contents to the UI.
final class LoginUnexpectedFailure extends LoginState {
  const LoginUnexpectedFailure();
}
