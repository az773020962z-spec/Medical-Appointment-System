import 'dart:async';
import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/core/storage/session_token_store.dart';
import 'package:medical/features/authentication/data/api_patient_auth_repository.dart';

import 'package:medical/features/profile/domain/password_repository.dart';
import 'package:medical/features/profile/data/http_password_repository.dart';

class Store implements SessionTokenStore {
  bool failClear = false;
  String? value = 'fixture';
  @override
  Future<String?> read() async => value;
  @override
  Future<void> save(String token) async {
    value = token;
  }

  @override
  Future<void> clear() async {
    if (failClear) throw Exception();
    value = null;
  }
}

const user = {'id': '11111111-1111-1111-1111-111111111111', 'full_name': 'علي'};
LoginResponse ok(Map data) => (
  status: 200,
  headers: <String, String>{},
  body: jsonEncode({'success': true, 'data': data}),
);
LoginResponse fail(int status, String code) => (
  status: status,
  headers: {'retry-after': '2'},
  body: jsonEncode({
    'success': false,
    'error_code': code,
    'errors': {
      'full_name': ['x'],
      'current_password': ['x'],
    },
  }),
);

class Wire {
  final replies = <Object>[];
  final calls = <(String, String, String)>[];
  Future<LoginResponse> send(
    String method,
    String path, {
    required Map<String, String> headers,
    required String body,
  }) async {
    expect(headers['Authorization'], 'Bearer fixture');
    calls.add((method, path, body));
    final next = replies.removeAt(0);
    if (next is Exception) throw next;
    if (next is Future<LoginResponse>) return next;
    return next as LoginResponse;
  }
}

void main() {
  late Wire wire;
  late Store store;
  late HttpPasswordRepository repo;
  setUp(() {
    wire = Wire();
    store = Store();
    repo = HttpPasswordRepository(wire.send, store);
  });
  final next = 'س' * 15 + ' ';
  Future<PasswordResult> change() =>
      repo.change(current: ' x ', next: next, confirmation: next);
  test('exact POST and explicit success clear', () async {
    wire.replies.add(ok({'reauthentication_required': true}));
    expect((await change()).outcome, PasswordOutcome.changed);
    expect(wire.calls.single, (
      'POST',
      '/api/v1/auth/change-password',
      jsonEncode({
        'current_password': ' x ',
        'password': next,
        'password_confirmation': next,
      }),
    ));
    expect(store.value, isNull);
  });
  test('422 and 429 preserve session, 401 expires', () async {
    wire.replies.addAll([
      fail(422, 'VALIDATION_FAILED'),
      fail(429, 'TOO_MANY_ATTEMPTS'),
      fail(401, 'UNAUTHENTICATED'),
    ]);
    expect((await change()).fields, {'current_password'});
    expect((await change()).retryAfter, 2);
    expect(store.value, isNotNull);
    expect((await change()).outcome, PasswordOutcome.expired);
    expect(store.value, isNull);
  });
  test('uncertain write probes me once without replay', () async {
    wire.replies.addAll([
      TimeoutException(''),
      ok({'user': user}),
      fail(500, 'SERVER_ERROR'),
      fail(401, 'UNAUTHENTICATED'),
    ]);
    expect((await change()).outcome, PasswordOutcome.unknown);
    expect(wire.calls.last, ('GET', '/api/v1/auth/me', ''));
    expect((await change()).outcome, PasswordOutcome.expired);
    expect(wire.calls.map((c) => c.$1), ['POST', 'GET', 'POST', 'GET']);
  });
  test('late response cannot clear another session', () async {
    final delay = Completer<LoginResponse>();
    wire.replies.add(delay.future);
    final done = change();
    await Future<void>.delayed(Duration.zero);
    store.value = 'other';
    delay.complete(ok({'reauthentication_required': true}));
    expect((await done).outcome, PasswordOutcome.changedSession);
    expect(store.value, 'other');
  });

  test('malformed success and unavailable me do not clear or retry', () async {
    wire.replies.addAll([
      ok({'reauthentication_required': false}),
      TimeoutException(''),
    ]);
    expect((await change()).outcome, PasswordOutcome.verifyLater);
    expect(store.value, isNotNull);
    expect(wire.calls.map((c) => c.$1), ['POST', 'GET']);
  });
  test(
    'cleanup failure is not reported as a completed login transition',
    () async {
      store.failClear = true;
      wire.replies.add(ok({'reauthentication_required': true}));
      expect((await change()).outcome, PasswordOutcome.cleanupFailed);
      expect(wire.calls, hasLength(1));
    },
  );
}
