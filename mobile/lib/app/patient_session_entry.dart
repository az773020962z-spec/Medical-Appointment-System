import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../features/authentication/data/http_login_transport.dart';
import '../features/authentication/domain/patient_auth_repository.dart';
import '../features/authentication/presentation/session_cubit.dart';
import 'patient_login_route.dart';

class PatientSessionEntry extends StatelessWidget {
  const PatientSessionEntry({super.key, this.repository});
  final PatientSessionRepository? repository;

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
