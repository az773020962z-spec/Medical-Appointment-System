/// Implement with secure device storage. Complete only after the write succeeds.
/// A failed write must not leave a newly usable session behind.
abstract interface class SessionTokenStore {
  Future<String?> read();
  Future<void> save(String token);
  Future<void> clear();
}
