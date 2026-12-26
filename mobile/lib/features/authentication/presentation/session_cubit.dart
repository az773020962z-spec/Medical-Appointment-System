import 'package:flutter_bloc/flutter_bloc.dart';

import '../domain/patient_auth_repository.dart';

enum SessionState {
  idle,
  checking,
  needsLogin,
  active,
  unavailable,
  signingOut,
  localOnly,
  cleanupFailed,
}

/// No token is exposed to presentation. A protected entry must call verify.
class SessionCubit extends Cubit<SessionState> {
  SessionCubit(this.repository) : super(SessionState.idle);

  final PatientSessionRepository repository;

  Future<void> verify({bool onStartup = false}) async {
    if (isClosed ||
        !const {
          SessionState.idle,
          SessionState.unavailable,
          SessionState.localOnly,
        }.contains(state)) {
      return;
    }
    emit(SessionState.checking);
    final status = await repository.verifySession();
    if (isClosed) return;
    emit(switch (status) {
      SessionStatus.active => SessionState.active,
      SessionStatus.signedOut =>
        onStartup ? SessionState.idle : SessionState.needsLogin,
      SessionStatus.unavailable => SessionState.unavailable,
    });
  }

  void finishLogin({required bool authenticated}) {
    if (!isClosed && state == SessionState.needsLogin) {
      emit(authenticated ? SessionState.active : SessionState.idle);
    }
  }

  Future<void> logout() async {
    if (isClosed ||
        !const {
          SessionState.active,
          SessionState.unavailable,
          SessionState.cleanupFailed,
        }.contains(state)) {
      return;
    }
    emit(SessionState.signingOut);
    try {
      final result = await repository.logout();
      if (!isClosed) {
        emit(
          result == LogoutResult.confirmed
              ? SessionState.idle
              : SessionState.localOnly,
        );
      }
    } on Exception {
      if (!isClosed) emit(SessionState.cleanupFailed);
    }
  }
}
