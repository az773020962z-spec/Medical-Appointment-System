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

  String? _loginNotice;
  String? get loginNotice => _loginNotice;

  /// نغادر الحساب أولًا ثم نطلب دخولًا صريحًا عند انتهاء الجلسة أو تغيير الكلمة.
  void requireLogin({required bool passwordChanged}) {
    if (isClosed || state != SessionState.active) return;
    _loginNotice = passwordChanged
        ? 'تم تغيير كلمة المرور. سجّل الدخول بالكلمة الجديدة.'
        : 'انتهت الجلسة. سجّل الدخول مجددًا.';
    emit(SessionState.needsLogin);
  }

  /// تعذّر التحقق يختلف عن فشل حذف الرمز، ولكل حالة إجراء استرداد مستقل.
  void sessionUnavailable({required bool cleanupFailed}) {
    if (isClosed || state != SessionState.active) return;
    emit(cleanupFailed ? SessionState.cleanupFailed : SessionState.unavailable);
  }

  void finishLogin({required bool authenticated}) {
    if (!isClosed && state == SessionState.needsLogin) {
      _loginNotice = null;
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
