import 'package:flutter/material.dart';

import '../features/authentication/domain/patient_auth_repository.dart';
import '../features/authentication/presentation/patient_login_page.dart';

enum PatientLoginOutcome { authenticated, guest, cancelled }

/// The caller retains the intended destination and may resume a protected
/// action only for [PatientLoginOutcome.authenticated].
Future<PatientLoginOutcome> openPatientLogin(
  BuildContext context, {
  required PatientAuthRepository repository,
  required VoidCallback onHelp,
  String? returnMessage,
}) async {
  final outcome = await Navigator.of(context).push<PatientLoginOutcome>(
    MaterialPageRoute<PatientLoginOutcome>(
      builder: (routeContext) {
        void finish(PatientLoginOutcome value) {
          if (ModalRoute.of(routeContext)?.isCurrent == true) {
            Navigator.of(routeContext).pop(value);
          }
        }

        return PatientLoginPage(
          repository: repository,
          returnMessage: returnMessage,
          onAuthenticated: () => finish(PatientLoginOutcome.authenticated),
          onGuest: () => finish(PatientLoginOutcome.guest),
          onBack: () => finish(PatientLoginOutcome.cancelled),
          onHelp: onHelp,
        );
      },
    ),
  );
  return outcome ?? PatientLoginOutcome.cancelled;
}
