import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/core/storage/secure_session_token_store.dart';
import 'package:medical/features/authentication/data/api_patient_auth_repository.dart';
import 'package:medical/features/authentication/data/http_login_transport.dart';
import 'package:medical/features/authentication/domain/patient_auth_repository.dart';

void main() {
  const store = SecureSessionTokenStore();
  const limit = Duration(seconds: 3);
  const phone = '+12025550123';
  const password = ' س ';
  setUp(() => FlutterSecureStorage.setMockInitialValues({}));

  test(
    'storage protects an existing token, reads and deletes only the patient token',
    () async {
      const storage = FlutterSecureStorage();
      await storage.write(key: 'other', value: 'untouched');
      await store.save('example-A');
      expect(await store.read(), 'example-A');
      await expectLater(store.save('example-B'), throwsException);
      await expectLater(store.save(' '), throwsFormatException);
      expect(await store.read(), 'example-A');
      await store.clear();
      expect(await store.read(), isNull);
      expect(await storage.read(key: 'other'), 'untouched');
    },
  );

  test(
    'rejects unsafe origins and off-origin request paths before sending',
    () async {
      for (final address in [
        '',
        'http://example.invalid',
        'https://name@example.invalid',
        'https://example.invalid/?x=1',
        'https://example.invalid/path',
      ]) {
        expect(
          () => HttpLoginTransport(origin: address, timeout: limit),
          throwsFormatException,
        );
      }
      final transport = HttpLoginTransport(
        origin: 'https://example.invalid',
        timeout: limit,
      );
      await expectLater(
        transport.send('POST', '//other.invalid/', headers: {}, body: ''),
        throwsFormatException,
      );
    },
  );

  test('R02 allows the documented debug emulator origin only on port 8001', () {
    for (final origin in [
      'http://127.0.0.1:8001',
      'http://10.0.2.2:8001',
      'https://example.invalid',
    ]) {
      expect(
        () => HttpLoginTransport(origin: origin, timeout: limit),
        returnsNormally,
      );
    }
    for (final origin in [
      'http://10.0.2.2',
      'http://10.0.2.2:8000',
      'http://10.0.2.3:8001',
      'http://10.0.2.2.example.invalid:8001',
    ]) {
      expect(
        () => HttpLoginTransport(origin: origin, timeout: limit),
        throwsFormatException,
      );
    }
  });

  test(
    'R03 interrupted write cannot be read or overwritten until cleanup',
    () async {
      FlutterSecureStorage.setMockInitialValues({
        'patient_access_pending': '1',
        'patient_access_token': 'partial',
      });
      await expectLater(store.read(), throwsException);
      await expectLater(store.save('example-B'), throwsException);
      await store.clear();
      expect(await store.read(), isNull);
      await store.save('example-B');
      expect(await store.read(), 'example-B');
    },
  );

  group('local HTTP only', () {
    late HttpServer server;
    late String origin;
    setUp(() async {
      server = await HttpServer.bind(InternetAddress.loopbackIPv4, 0);
      origin = 'http://127.0.0.1:${server.port}';
    });
    tearDown(() async {
      await server.close(force: true);
    });

    Future<LoginResult> login({Duration timeout = limit}) =>
        ApiPatientAuthRepository(
          HttpLoginTransport(origin: origin, timeout: timeout).send,
          store,
        ).login(phone: phone, password: password);

    test(
      'Me and Logout send Bearer on loopback and remove the local token',
      () async {
        final paths = <String>[];
        server.listen((request) async {
          paths.add('${request.method} ${request.uri.path}');
          expect(request.headers.value('Authorization'), 'Bearer EXAMPLE_ONLY');
          expect(await utf8.decoder.bind(request).join(), isEmpty);
          final data = request.method == 'GET'
              ? {
                  'user': {
                    'id': '00000000-0000-4000-8000-000000000001',
                    'full_name': 'test',
                  },
                }
              : <String, Object>{};
          request.response.write(
            jsonEncode({'success': true, 'message': 'ok', 'data': data}),
          );
          await request.response.close();
        });
        final sessions = ApiPatientAuthRepository(
          HttpLoginTransport(
            origin: origin,
            timeout: const Duration(seconds: 15),
          ).send,
          store,
        );
        await store.save('EXAMPLE_ONLY');
        expect(await sessions.verifySession(), SessionStatus.active);
        expect(await sessions.logout(), LogoutResult.confirmed);
        expect(await store.read(), isNull);
        expect(await sessions.verifySession(), SessionStatus.signedOut);
        expect(paths, ['GET /api/v1/auth/me', 'POST /api/v1/auth/logout']);
      },
    );

    test(
      'POST sends UTF-8 JSON and handles UTF-8 replies without charset',
      () async {
        final requestSeen = Completer<void>();
        server.listen((request) async {
          expect(request.method, 'POST');
          expect(request.uri.path, '/api/v1/auth/login');
          expect(request.headers.value('Accept'), 'application/json');
          expect(request.headers.contentType?.mimeType, 'application/json');
          expect(jsonDecode(await utf8.decoder.bind(request).join()), {
            'phone': phone,
            'password': password,
          });
          request.response.headers.contentType = ContentType(
            'application',
            'json',
          );
          request.response.add(
            utf8.encode(
              jsonEncode({
                'success': true,
                'message': 'تم',
                'data': {
                  'token_type': 'Bearer',
                  'access_token': 'EXAMPLE_ONLY',
                  'user': {
                    'id': '00000000-0000-4000-8000-000000000001',
                    'full_name': 'اختبار محلي',
                  },
                },
              }),
            ),
          );
          await request.response.close();
          requestSeen.complete();
        });
        final result = await login() as LoginSucceeded;
        await requestSeen.future;
        expect(result.fullName, 'اختبار محلي');
        expect(await store.read(), 'EXAMPLE_ONLY');
      },
    );

    test(
      'preserves Retry-After and does not store a rejected response',
      () async {
        server.listen((request) async {
          await request.drain<void>();
          request.response.statusCode = 429;
          request.response.headers.set('Retry-After', '17');
          request.response.write(
            '{"success":false,"message":"wait","error_code":"TOO_MANY_ATTEMPTS","errors":{}}',
          );
          await request.response.close();
        });
        expect(
          (await login() as LoginRateLimited).retryAfter,
          const Duration(seconds: 17),
        );
        expect(await store.read(), isNull);
      },
    );

    test('does not replay credentials on redirect', () async {
      var calls = 0;
      server.listen((request) async {
        calls++;
        await request.drain<void>();
        request.response.statusCode = 307;
        request.response.headers.set('Location', '/elsewhere');
        await request.response.close();
      });
      await expectLater(login(), throwsFormatException);
      expect(calls, 1);
      expect(await store.read(), isNull);
    });

    test('stalled reply times out without storing a token', () async {
      server.listen((request) => request.drain<void>());
      expect(
        await login(timeout: const Duration(milliseconds: 250)),
        isA<LoginTimedOut>(),
      );
      expect(await store.read(), isNull);
    });

    test('closed local port maps to offline', () async {
      await server.close(force: true);
      expect(await login(), isA<LoginOffline>());
    });
  });
}
