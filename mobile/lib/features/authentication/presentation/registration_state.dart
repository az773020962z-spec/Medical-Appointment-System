enum RegistrationPhase { editing, submitting, authenticated, loginRequired }

/// No credentials or session tokens are retained by the presentation state.
class RegistrationState {
  const RegistrationState({
    this.phase = RegistrationPhase.editing,
    this.errors = const {},
    this.message,
    this.waiting = false,
  });
  final RegistrationPhase phase;
  final Map<String, String> errors;
  final String? message;
  final bool waiting;
  bool get canSubmit => phase == RegistrationPhase.editing && !waiting;
}
