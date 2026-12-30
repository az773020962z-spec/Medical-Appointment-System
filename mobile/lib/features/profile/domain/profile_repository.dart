import 'patient_profile.dart';

enum ProfileFailure {
  expired,
  invalidName,
  unavailable,
  cleanupFailed,
  changedSession,
}

/// تسمح الواجهة بقراءة الحساب وتعديل الاسم فقط، ولا تقبل هاتفًا للتعديل.
abstract interface class ProfileRepository {
  Future<PatientProfile> load();
  Future<PatientProfile> rename(PatientProfile profile, ProfileName name);
}
