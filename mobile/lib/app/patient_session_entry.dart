import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../core/storage/secure_session_token_store.dart';
import '../features/profile/data/http_password_repository.dart';
import '../features/profile/data/http_profile_repository.dart';
import '../features/profile/domain/password_repository.dart';
import '../features/profile/domain/profile_repository.dart';
import '../features/profile/presentation/patient_profile_page.dart';
import '../features/profile/presentation/password_change_card.dart';
import '../features/authentication/data/http_login_transport.dart';
import '../features/authentication/domain/patient_auth_repository.dart';
import '../features/authentication/presentation/session_cubit.dart';
import 'patient_login_route.dart';

typedef AccountServices = ({
  ProfileRepository profile,
  PasswordRepository password,
});

enum _AccountExit { logout, changed, expired, unavailable, cleanupFailed }

class PatientSessionEntry extends StatelessWidget {
  const PatientSessionEntry({super.key, this.repository, this.accountServices});
  final PatientSessionRepository? repository;
  final AccountServices Function()? accountServices;

  /// تستخدم الشاشتان عنوان السحابة ومخزن الجلسة نفسيهما، دون كشف الرمز للواجهة.
  static AccountServices _services() {
    final transport = HttpLoginTransport(
      origin: const String.fromEnvironment('CLOUD_BASE_URL'),
      timeout: const Duration(seconds: 15),
    );
    const tokens = SecureSessionTokenStore();
    return (
      profile: HttpProfileRepository(transport.send, tokens),
      password: HttpPasswordRepository(transport.send, tokens),
    );
  }

  /// تُغلق صفحة الحساب قبل استدعاء مستمع الجلسة كي يفتح Login مرة واحدة.
  Future<void> _openProfile(BuildContext context, SessionCubit session) async {
    if (session.state != SessionState.active ||
        ModalRoute.of(context)?.isCurrent != true) {
      return;
    }
    final services = (accountServices ?? _services)();
    final result = await Navigator.of(context).push<_AccountExit>(
      MaterialPageRoute(
        builder: (route) {
          void finish(_AccountExit reason) {
            if (ModalRoute.of(route)?.isCurrent == true) {
              Navigator.of(route).pop(reason);
            }
          }

          return PatientProfilePage(
            repository: services.profile,
            onLogout: () => finish(_AccountExit.logout),
            onSessionFailure: (failure) => finish(switch (failure) {
              ProfileFailure.expired => _AccountExit.expired,
              ProfileFailure.cleanupFailed => _AccountExit.cleanupFailed,
              _ => _AccountExit.unavailable,
            }),
            passwordSection: (onBusy) => PasswordChangeCard(
              repository: services.password,
              onBusy: onBusy,
              onSessionResult: (status) => finish(switch (status) {
                PasswordOutcome.changed => _AccountExit.changed,
                PasswordOutcome.expired => _AccountExit.expired,
                PasswordOutcome.cleanupFailed => _AccountExit.cleanupFailed,
                _ => _AccountExit.unavailable,
              }),
            ),
          );
        },
      ),
    );
    if (!context.mounted || result == null) return;
    switch (result) {
      case _AccountExit.logout:
        await session.logout();
      case _AccountExit.changed || _AccountExit.expired:
        session.requireLogin(passwordChanged: result == _AccountExit.changed);
      case _AccountExit.cleanupFailed || _AccountExit.unavailable:
        session.sessionUnavailable(
          cleanupFailed: result == _AccountExit.cleanupFailed,
        );
    }
  }

  static PatientSessionRepository? _configuredRepository() {
    try {
      return createPatientLoginRepository(timeout: const Duration(seconds: 15));
    } on FormatException {
      return null;
    } on ArgumentError {
      return null;
    }
  }

  @override
  Widget build(BuildContext context) {
    final sessions = repository ?? _configuredRepository();
    if (sessions == null) {
      return const Card(
        child: ListTile(
          leading: Icon(Icons.login),
          title: Text('تسجيل الدخول'),
          subtitle: Text('خدمة تسجيل الدخول غير مهيأة حاليًا.'),
          enabled: false,
        ),
      );
    }
    return BlocProvider(
      lazy: false,
      create: (_) => SessionCubit(sessions)..verify(onStartup: true),
      child: BlocConsumer<SessionCubit, SessionState>(
        listener: (context, state) async {
          if (state != SessionState.needsLogin) return;
          final cubit = context.read<SessionCubit>();
          if (ModalRoute.of(context)?.isCurrent != true) {
            cubit.finishLogin(authenticated: false);
            return;
          }
          final outcome = await openPatientLogin(
            context,
            repository: cubit.repository,
            returnMessage: cubit.loginNotice,
            onHelp: () => ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(
                content: Text('المساعدة والسياسات غير متاحة حاليًا.'),
              ),
            ),
          );
          cubit.finishLogin(
            authenticated: outcome == PatientLoginOutcome.authenticated,
          );
        },
        builder: (context, state) {
          final cubit = context.read<SessionCubit>();
          final busy =
              state == SessionState.checking ||
              state == SessionState.signingOut;
          final canLogout =
              state == SessionState.active ||
              state == SessionState.cleanupFailed;
          final message = switch (state) {
            SessionState.active => 'تم تسجيل الدخول.',
            SessionState.unavailable =>
              'تعذّر التحقق من الجلسة. أعد المحاولة أو سجّل الخروج.',
            SessionState.cleanupFailed =>
              'تعذّر تأكيد حذف الجلسة. أعد محاولة الخروج.',
            SessionState.localOnly =>
              'تم الخروج محليًا. لم يتأكد إبطال الجلسة على الخادم.',
            _ => null,
          };
          return Card(
            child: Column(
              children: [
                if (state == SessionState.active)
                  ListTile(
                    leading: const Icon(Icons.person_outline),
                    title: const Text('حسابي'),
                    onTap: () => _openProfile(context, cubit),
                  ),
                ListTile(
                  leading: busy
                      ? const SizedBox.square(
                          dimension: 22,
                          child: CircularProgressIndicator(),
                        )
                      : Icon(canLogout ? Icons.logout : Icons.login),
                  title: Text(switch (state) {
                    SessionState.checking => 'جارٍ التحقق من الجلسة',
                    SessionState.signingOut => 'جارٍ تسجيل الخروج',
                    SessionState.unavailable => 'إعادة التحقق',
                    _ => canLogout ? 'تسجيل الخروج' : 'تسجيل الدخول',
                  }),
                  subtitle: message == null ? null : Text(message),
                  onTap: busy || state == SessionState.needsLogin
                      ? null
                      : canLogout
                      ? cubit.logout
                      : cubit.verify,
                ),
                if (state == SessionState.unavailable)
                  TextButton(
                    onPressed: cubit.logout,
                    child: const Text('تسجيل الخروج'),
                  ),
              ],
            ),
          );
        },
      ),
    );
  }
}
