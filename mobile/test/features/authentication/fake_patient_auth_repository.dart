import 'package:medical/features/authentication/domain/patient_auth_repository.dart';

final class FakePatientAuthRepository implements PatientAuthRepository {
  FakePatientAuthRepository(this.onLogin);

  final Future<LoginResult> Function(String phone, String password) onLogin;
  int _calls = 0;
  int get calls => _calls;

  @override
  Future<LoginResult> login({required String phone, required String password}) {
    _calls++;
    return onLogin(phone, password);
  }
}
