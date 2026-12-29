enum PasswordOutcome {
  changed,
  expired,
  invalid,
  limited,
  unknown,
  verifyLater,
  cleanupFailed,
  changedSession,
}

class PasswordResult {
  const PasswordResult(this.outcome, {this.fields = const {}, this.retryAfter});
  final PasswordOutcome outcome;
  final Set<String> fields;
  final int? retryAfter;
}

abstract interface class PasswordRepository {
  Future<PasswordResult> change({
    required String current,
    required String next,
    required String confirmation,
  });
}
