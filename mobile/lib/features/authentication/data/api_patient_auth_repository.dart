import 'dart:async';
import 'dart:convert';
import 'dart:io';

import '../../../core/storage/session_token_store.dart';
import '../domain/patient_auth_repository.dart';
import '../domain/patient_registration_repository.dart';

/// The transport supplies the cloud origin and returns the UTF-8 response text.
typedef LoginResponse = ({
  int status,
  Map<String, String> headers,
  String body,
});
typedef AuthRequest =
    Future<LoginResponse> Function(
      String method,
      String path, {
      required Map<String, String> headers,
      required String body,
    });

class ApiPatientAuthRepository
    implements PatientSessionRepository, PatientRegistrationRepository {
  ApiPatientAuthRepository(this._send, this._tokens);

  final AuthRequest _send;
  final SessionTokenStore _tokens;

  static final _uuid = RegExp(
    r'^[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}$',
  );

  @override
  Future<RegistrationResult> registerAndLogin({
    required String fullName,
    required String phone,
    required String password,
    required String confirmation,
  }) async {
    if (await _tokens.read() != null) {
      throw StateError('Verify the existing session before registration');
    }
    try {
      final response = await _send(
        'POST',
        '/api/v1/auth/register',
        headers: const {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'full_name': fullName,
          'phone': phone,
          'password': password,
          'password_confirmation': confirmation,
        }),
      );
      final Object? json = jsonDecode(response.body);
      if ((response.status, json) case (
        201,
        {
          'success': true,
          'data': {
            'user': {'id': final String id, 'full_name': final String name},
          },
        },
      ) when _uuid.hasMatch(id) && name.trim().isNotEmpty) {
        try {
          return AccountCreated(await login(phone: phone, password: password));
        } on Exception {
          return const AccountCreated(null);
        }
      }
      if (json case {
        'success': false,
        'error_code': final String code,
        'errors': final Map<String, dynamic> errors,
      }) {
        switch ((response.status, code)) {
          case (409, 'PHONE_ALREADY_REGISTERED'):
            return const PhoneAlreadyRegistered();
          case (422, 'VALIDATION_FAILED'):
            return RegistrationInvalid({
              for (final key in const [
                'full_name',
                'phone',
                'password',
                'password_confirmation',
              ])
                if (errors.containsKey(key)) key: _messages(errors, key),
            });
          case (429, 'TOO_MANY_ATTEMPTS'):
            return RegistrationLimited(_retryAfter(response.headers));
        }
      }
    } on Exception {
      return const RegistrationUnconfirmed();
    }
    return const RegistrationUnconfirmed();
  }

  @override
  Future<LoginResult> login({
    required String phone,
    required String password,
  }) async {
    if (await _tokens.read() != null) {
      throw Exception('Verify the existing session before login');
    }
    final LoginResponse response;
    try {
      response = await _send(
        'POST',
        '/api/v1/auth/login',
        headers: const {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: jsonEncode({'phone': phone, 'password': password}),
      );
    } on TimeoutException {
      return const LoginTimedOut();
    } on SocketException {
      return const LoginOffline();
    }

    // Do not propagate a decoder exception containing the raw response.
    final Object? json;
    try {
      json = jsonDecode(response.body);
    } on FormatException {
      throw const FormatException('Invalid login JSON');
    }

    if ((response.status, json)
        case (
          200,
          {
            'success': true,
            'message': String _,
            'data': {
              'token_type': 'Bearer',
              'access_token': final String token,
              'user': {'id': final String id, 'full_name': final String name},
            },
          },
        )
        when token.trim().isNotEmpty &&
            _uuid.hasMatch(id) &&
            name.trim().isNotEmpty) {
      await _tokens.save(token);
      return LoginSucceeded(accountId: id, fullName: name);
    }

    if (json case {
      'success': false,
      'message': String _,
      'error_code': final String code,
      'errors': final Map<String, dynamic> errors,
    }) {
      switch ((response.status, code)) {
        case (401, 'INVALID_CREDENTIALS'):
          return const LoginRejected();
        case (422, 'VALIDATION_FAILED'):
          return LoginValidationFailed(
            phone: _messages(errors, 'phone'),
            password: _messages(errors, 'password'),
          );
        case (429, 'TOO_MANY_ATTEMPTS'):
          return LoginRateLimited(retryAfter: _retryAfter(response.headers));
      }
    }
    throw const FormatException('Unexpected login response');
  }

  Future<LoginResponse> _protected(String method, String path, String token) =>
      _send(
        method,
        path,
        headers: {
          'Accept': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: '',
      );

  @override
  Future<SessionStatus> verifySession() async {
    try {
      final token = await _tokens.read();
      if (token == null) return SessionStatus.signedOut;
      final response = await _protected('GET', '/api/v1/auth/me', token);
      final Object? json = jsonDecode(response.body);
      if ((response.status, json) case (
        200,
        {
          'success': true,
          'message': String _,
          'data': {
            'user': {'id': final String id, 'full_name': final String name},
          },
        },
      ) when _uuid.hasMatch(id) && name.trim().isNotEmpty) {
        return SessionStatus.active;
      }
      if ((response.status, json) case (
        401,
        {
          'success': false,
          'error_code': 'UNAUTHENTICATED',
          'message': String _,
          'errors': Map _,
        },
      )) {
        await _tokens.clear();
        return SessionStatus.signedOut;
      }
    } on Exception {
      // Network or storage failure does not establish that a session expired.
    }
    return SessionStatus.unavailable;
  }

  @override
  Future<LogoutResult> logout() async {
    var confirmed = false;
    try {
      final token = await _tokens.read();
      if (token != null) {
        final response = await _protected('POST', '/api/v1/auth/logout', token);
        if ((response.status, jsonDecode(response.body)) case (
          200,
          {'success': true, 'message': String _, 'data': Map _},
        )) {
          confirmed = true;
        }
      }
    } on Exception {
      // Explicit logout still clears local credentials while offline.
    }
    await _tokens.clear();
    return confirmed ? LogoutResult.confirmed : LogoutResult.localOnly;
  }

  static List<String> _messages(Map<String, dynamic> errors, String field) {
    if (!errors.containsKey(field)) return const [];
    final messages = errors[field];
    if (messages is! List || messages.any((item) => item is! String)) {
      throw const FormatException('Invalid login field errors');
    }
    return messages.cast<String>();
  }

  static Duration? _retryAfter(Map<String, String> headers) {
    for (final entry in headers.entries) {
      if (entry.key.toLowerCase() != 'retry-after') continue;
      final value = entry.value.trim();
      if (!RegExp(r'^[0-9]+$').hasMatch(value)) return null;
      final seconds = int.tryParse(value);
      if (seconds == null) return null;
      final duration = Duration(seconds: seconds);
      return duration.inSeconds == seconds ? duration : null;
    }
    return null;
  }
}
