import 'dart:convert';
import '../../../core/storage/session_token_store.dart';
import '../../authentication/data/api_patient_auth_repository.dart';
import '../domain/password_repository.dart';

final class HttpPasswordRepository implements PasswordRepository {
  HttpPasswordRepository(this._send, this._tokens);
  final AuthRequest _send;
  final SessionTokenStore _tokens;
  static const _stale = PasswordResult(PasswordOutcome.changedSession);
  Future<PasswordResult> _clear(String token, PasswordOutcome result) async {
    try {
      if (await _tokens.read() != token) return _stale;
      await _tokens.clear();
      return PasswordResult(result);
    } on Exception {
      return const PasswordResult(PasswordOutcome.cleanupFailed);
    }
  }

  @override
  Future<PasswordResult> change({
    required String current,
    required String next,
    required String confirmation,
  }) async {
    final String? token;
    try {
      token = await _tokens.read();
    } on Exception {
      return const PasswordResult(PasswordOutcome.verifyLater);
    }
    if (token == null || token.isEmpty) {
      return const PasswordResult(PasswordOutcome.expired);
    }
    final headers = {
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
    };
    try {
      final response = await _send(
        'POST',
        '/api/v1/auth/change-password',
        headers: {...headers, 'Content-Type': 'application/json'},
        body: jsonEncode({
          'current_password': current,
          'password': next,
          'password_confirmation': confirmation,
        }),
      );
      if (await _tokens.read() != token) return _stale;
      if (response.status == 429) {
        final seconds = int.tryParse(
          response.headers['retry-after'] ??
              response.headers['Retry-After'] ??
              '',
        );
        return PasswordResult(
          PasswordOutcome.limited,
          retryAfter: seconds != null && seconds > 0 ? seconds : null,
        );
      }
      final Object? json = jsonDecode(response.body);
      switch ((response.status, json)) {
        case (
          200,
          {'success': true, 'data': {'reauthentication_required': true}},
        ):
          return _clear(token, PasswordOutcome.changed);
        case (401, {'success': false, 'error_code': 'UNAUTHENTICATED'}):
          return _clear(token, PasswordOutcome.expired);
        case (
          422,
          {
            'success': false,
            'error_code': 'VALIDATION_FAILED',
            'errors': final Map errors,
          },
        ):
          return PasswordResult(
            PasswordOutcome.invalid,
            fields: {
              for (final key in [
                'current_password',
                'password',
                'password_confirmation',
              ])
                if (errors.containsKey(key)) key,
            },
          );
      }
    } on Exception {
      /* Never replay a mutation after losing its response. */
    }
    try {
      if (await _tokens.read() != token) return _stale;
      final me = await _send(
        'GET',
        '/api/v1/auth/me',
        headers: headers,
        body: '',
      );
      if (await _tokens.read() != token) return _stale;
      final Object? data = jsonDecode(me.body);
      if ((me.status, data) case (
        401,
        {'success': false, 'error_code': 'UNAUTHENTICATED'},
      )) {
        return _clear(token, PasswordOutcome.expired);
      }
      if ((me.status, data) case (
        200,
        {
          'success': true,
          'data': {'user': {'id': String _, 'full_name': String _}},
        },
      )) {
        return const PasswordResult(PasswordOutcome.unknown);
      }
    } on Exception {
      /* Keep local credentials until verification succeeds. */
    }
    return const PasswordResult(PasswordOutcome.verifyLater);
  }
}
