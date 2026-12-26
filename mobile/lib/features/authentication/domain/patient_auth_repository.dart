/// The caller supplies an international phone number and the unchanged password.
abstract interface class PatientAuthRepository {
  Future<LoginResult> login({required String phone, required String password});
}

enum SessionStatus { signedOut, active, unavailable }

enum LogoutResult { confirmed, localOnly }

abstract interface class PatientSessionRepository
    implements PatientAuthRepository {
  Future<SessionStatus> verifySession();
  Future<LogoutResult> logout();
}

sealed class LoginResult {
  const LoginResult();
}

/// Return only after secure session storage succeeds. Keep tokens out of UI state.
final class LoginSucceeded extends LoginResult {
  const LoginSucceeded({required this.accountId, required this.fullName});

  final String accountId;
  final String fullName;
}

final class LoginRejected extends LoginResult {
  const LoginRejected();
}

final class LoginValidationFailed extends LoginResult {
  LoginValidationFailed({
    List<String> phone = const [],
    List<String> password = const [],
  }) : phone = List.unmodifiable(phone),
       password = List.unmodifiable(password);

  final List<String> phone;
  final List<String> password;
}

final class LoginRateLimited extends LoginResult {
  const LoginRateLimited({this.retryAfter});

  final Duration? retryAfter;
}

final class LoginOffline extends LoginResult {
  const LoginOffline();
}

final class LoginTimedOut extends LoginResult {
  const LoginTimedOut();
}
