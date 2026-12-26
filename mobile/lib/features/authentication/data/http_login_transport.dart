import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../../../core/storage/secure_session_token_store.dart';
import 'api_patient_auth_repository.dart';

/// The application supplies the timeout when it wires the login route.
ApiPatientAuthRepository createPatientLoginRepository({
  required Duration timeout,
}) {
  final transport = HttpLoginTransport(
    origin: const String.fromEnvironment('CLOUD_BASE_URL'),
    timeout: timeout,
  );
  return ApiPatientAuthRepository(
    transport.send,
    const SecureSessionTokenStore(),
  );
}

class HttpLoginTransport {
  HttpLoginTransport({required String origin, required this.timeout})
    : _origin = _validate(origin) {
    if (timeout <= Duration.zero) throw ArgumentError('Invalid login timeout');
  }

  final Uri _origin;
  final Duration timeout;

  static Uri _validate(String address) {
    final uri = Uri.tryParse(address);
    if (uri == null ||
        uri.host.isEmpty ||
        uri.userInfo.isNotEmpty ||
        uri.hasQuery ||
        uri.hasFragment ||
        (uri.path.isNotEmpty && uri.path != '/')) {
      throw const FormatException('Invalid cloud origin');
    }
    final local =
        kDebugMode &&
        uri.scheme == 'http' &&
        (uri.host == '127.0.0.1' ||
            uri.host == '::1' ||
            (uri.host == '10.0.2.2' && uri.port == 8001));
    if (uri.scheme != 'https' && !local) {
      throw const FormatException('Login requires HTTPS');
    }
    return uri;
  }

  Future<LoginResponse> send(
    String method,
    String path, {
    required Map<String, String> headers,
    required String body,
  }) async {
    final target = _origin.resolve(path);
    if (target.origin != _origin.origin || target.userInfo.isNotEmpty) {
      throw const FormatException('Invalid login destination');
    }
    final request = http.Request(method, target)
      ..followRedirects = false
      ..headers.addAll(headers);
    if (body.isNotEmpty) request.bodyBytes = utf8.encode(body);
    final client = http.Client();
    try {
      final response = await client
          .send(request)
          .then(http.Response.fromStream)
          .timeout(timeout);
      if (response.statusCode >= 300 && response.statusCode < 400) {
        throw const FormatException('Unexpected login redirect');
      }
      return (
        status: response.statusCode,
        headers: response.headers,
        body: utf8.decode(response.bodyBytes),
      );
    } on SocketException {
      rethrow;
    } on http.ClientException {
      throw const SocketException('Login connection failed');
    } finally {
      client.close();
    }
  }
}
