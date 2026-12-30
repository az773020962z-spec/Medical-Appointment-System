import 'dart:convert';
import '../../../core/storage/session_token_store.dart';
import '../../authentication/data/api_patient_auth_repository.dart';
import '../domain/patient_profile.dart';
import '../domain/profile_repository.dart';

/// لكل فتح لشاشة الحساب مستودع مستقل يرتبط بالجلسة التي قرأت البيانات.
final class HttpProfileRepository implements ProfileRepository {
  HttpProfileRepository(this._send, this._tokens);
  final AuthRequest _send;
  final SessionTokenStore _tokens;
  String? _boundToken;
  @override
  Future<PatientProfile> load() => _request();
  @override
  Future<PatientProfile> rename(PatientProfile profile, ProfileName name) =>
      _request(previous: profile, name: name);

  /// تطلب القراءة الهاتف صراحةً، بينما يقتصر جسم PATCH على الاسم.
  Future<PatientProfile> _request({
    PatientProfile? previous,
    ProfileName? name,
  }) async {
    try {
      final token = await _tokens.read();
      if (token == null || token.isEmpty) throw ProfileFailure.expired;
      if ((_boundToken != null || name != null) && _boundToken != token) {
        throw ProfileFailure.changedSession;
      }
      final response = await _send(
        name == null ? 'GET' : 'PATCH',
        name == null ? '/api/v1/auth/me?include=phone' : '/api/v1/auth/profile',
        headers: {
          'Accept': 'application/json',
          'Authorization': 'Bearer $token',
          if (name != null) 'Content-Type': 'application/json',
        },
        body: name == null ? '' : jsonEncode({'full_name': name.value}),
      );
      // لا نطبّق ردًا متأخرًا أو نمسح جلسة جديدة بعد تبدّل الرمز.
      if (await _tokens.read() != token) throw ProfileFailure.changedSession;
      final Object? body = jsonDecode(response.body);
      if ((response.status, body) case (
        401,
        {'success': false, 'error_code': 'UNAUTHENTICATED'},
      )) {
        try {
          await _tokens.clear();
        } on Exception {
          throw ProfileFailure.cleanupFailed;
        }
        throw ProfileFailure.expired;
      }
      if ((response.status, body) case (
        422,
        {
          'success': false,
          'error_code': 'VALIDATION_FAILED',
          'errors': {'full_name': List _},
        },
      )) {
        throw ProfileFailure.invalidName;
      }
      if ((response.status, body) case (
        200,
        {'success': true, 'data': {'user': final Map<String, dynamic> user}},
      )) {
        if (user case {
          'id': final String id,
          'full_name': final String fullName,
        }) {
          if (previous != null) {
            return previous.afterRename(accountId: id, savedName: fullName) ??
                (throw ProfileFailure.changedSession);
          }
          final phone = user['phone'];
          if (RegExp(
                r'^[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}$',
              ).hasMatch(id) &&
              fullName.trim().isNotEmpty &&
              (!user.containsKey('phone') ||
                  (phone is String &&
                      RegExp(r'^\+[1-9][0-9]{1,14}$').hasMatch(phone)))) {
            _boundToken = token;
            return PatientProfile(
              id: id,
              fullName: fullName,
              phone: phone as String?,
            );
          }
        }
      }
    } on Exception {
      throw ProfileFailure.unavailable;
    }
    throw ProfileFailure.unavailable;
  }
}
