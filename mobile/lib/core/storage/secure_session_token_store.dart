import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'session_token_store.dart';

class SecureSessionTokenStore implements SessionTokenStore {
  const SecureSessionTokenStore();

  // Keep the namespace in sync with both Android backup rule files.
  static const _storage = FlutterSecureStorage(
    aOptions: AndroidOptions(
      storageNamespace: 'mawaeedi_session',
      resetOnError: false,
    ),
    iOptions: IOSOptions(
      accessibility: KeychainAccessibility.unlocked_this_device,
    ),
  );
  static const _key = 'patient_access_token';

  // A write interrupted before confirmation must not become a usable session.
  static const _pending = 'patient_access_pending';
  static bool _writing = false;

  @override
  Future<String?> read() async {
    if (await _storage.read(key: _pending) != null) {
      throw Exception('Session storage requires cleanup');
    }
    return _storage.read(key: _key);
  }

  @override
  Future<void> save(String token) async {
    if (token.trim().isEmpty) {
      throw const FormatException('Empty session token');
    }
    if (_writing) throw Exception('Session write in progress');
    _writing = true;
    try {
      // Never clean up an earlier session on a preflight failure.
      if (await read() != null) throw Exception('Session already exists');
      await _storage.write(key: _pending, value: '1');
      try {
        await _storage.write(key: _key, value: token);
        if (await _storage.read(key: _key) != token) {
          throw Exception('Session write not confirmed');
        }
        await _storage.delete(key: _pending);
      } on Exception {
        await clear();
        rethrow;
      }
    } finally {
      _writing = false;
    }
  }

  @override
  Future<void> clear() async {
    await _storage.delete(key: _key);
    if (await _storage.read(key: _key) != null) {
      throw Exception('Session removal not confirmed');
    }
    await _storage.delete(key: _pending);
  }
}
