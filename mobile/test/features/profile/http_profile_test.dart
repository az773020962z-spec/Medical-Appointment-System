import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/core/storage/session_token_store.dart';
import 'package:medical/features/authentication/data/api_patient_auth_repository.dart';

import 'package:medical/features/profile/domain/patient_profile.dart';
import 'package:medical/features/profile/domain/profile_repository.dart';
import 'package:medical/features/profile/data/http_profile_repository.dart';

class Store implements SessionTokenStore {
  String? value = 'fixture';
  @override
  Future<String?> read() async => value;
  @override
  Future<void> save(String token) async {
    value = token;
  }

  @override
  Future<void> clear() async {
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
  final name = ProfileName.parse(' علي ')!;
  late Wire wire;
  late Store store;
  late HttpProfileRepository repo;
  setUp(() {
    wire = Wire();
    store = Store();
    repo = HttpProfileRepository(wire.send, store);
  });
  test('GET phone then PATCH name only', () async {
    wire.replies.addAll([
      ok({
        'user': {...user, 'phone': '+12025550123'},
      }),
      ok({'user': user}),
    ]);
    final saved = await repo.rename(await repo.load(), name);
    expect(saved.phone, '+12025550123');
    expect(wire.calls.first, ('GET', '/api/v1/auth/me?include=phone', ''));
    expect(wire.calls.last, (
      'PATCH',
      '/api/v1/auth/profile',
      jsonEncode({'full_name': 'علي'}),
    ));
  });
  test('legacy read and stale write', () async {
    wire.replies.add(ok({'user': user}));
    final loaded = await repo.load();
    expect(loaded.phone, isNull);
    store.value = 'other';
    await expectLater(
      repo.rename(loaded, name),
      throwsA(ProfileFailure.changedSession),
    );
    expect(wire.calls, hasLength(1));
  });
  test('malformed and 422 keep session, 401 clears', () async {
    wire.replies.addAll([
      ok({}),
      ok({'user': user}),
      fail(422, 'VALIDATION_FAILED'),
      fail(401, 'UNAUTHENTICATED'),
    ]);
    await expectLater(repo.load(), throwsA(ProfileFailure.unavailable));
    await expectLater(
      repo.rename(await repo.load(), name),
      throwsA(ProfileFailure.invalidName),
    );
    expect(store.value, isNotNull);
    await expectLater(repo.load(), throwsA(ProfileFailure.expired));
    expect(store.value, isNull);
  });

  test('no token avoids HTTP and malformed phone is not displayed', () async {
    store.value = null;
    await expectLater(repo.load(), throwsA(ProfileFailure.expired));
    expect(wire.calls, isEmpty);
    store.value = 'fixture';
    wire.replies.add(
      ok({
        'user': {...user, 'phone': 42},
      }),
    );
    await expectLater(repo.load(), throwsA(ProfileFailure.unavailable));
  });
  test('PATCH cannot attach another account to this phone', () async {
    wire.replies.addAll([
      ok({'user': user}),
      ok({
        'user': {...user, 'id': 'different'},
      }),
    ]);
    await expectLater(
      repo.rename(await repo.load(), name),
      throwsA(ProfileFailure.changedSession),
    );
  });
}
