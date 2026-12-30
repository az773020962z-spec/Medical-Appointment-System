import 'package:flutter_test/flutter_test.dart';
import 'package:medical/features/profile/domain/password_change_input.dart';

void main() {
  test('rejects PCRE whitespace only and preserves meaningful spaces', () {
    bool valid(String next) =>
        PasswordChangeInput.validNew(current: 'a' * 15, next: next);
    for (final blank in [
      '\u00A0',
      '\u0085',
      '\u180E',
      ' \t\u2003\u202F\u3000',
    ]) {
      expect(valid(blank * (15 ~/ blank.length)), isFalse);
    }
    expect(valid('\uFEFF' * 15), isTrue);
    final raw = '\u00A0 س${' ' * 11}\u3000';
    expect(valid(raw), isTrue);
    expect(PasswordChangeInput.confirmed(raw, raw), isTrue);
    expect(PasswordChangeInput.confirmed(raw, raw.trim()), isFalse);
  });

  test('current password has no new minimum or trimming', () {
    for (final value in ['x', '𐐀' * 255]) {
      expect(PasswordChangeInput.validCurrent(value), isTrue);
    }
    for (final value in ['', 'x\u0000', '𐐀' * 256, 'x' * 255 + ' ']) {
      expect(PasswordChangeInput.validCurrent(value), isFalse);
    }
  });

  test('new password counts code points and UTF-8 bytes separately', () {
    bool valid(String next) =>
        PasswordChangeInput.validNew(current: 'a' * 15, next: next);
    expect(valid('𐐀' * 14), isFalse);
    expect(valid('𐐀' * 15), isTrue);
    expect(valid('س' * 36), isTrue);
    expect(valid('س' * 36 + 'x'), isFalse);
    expect(valid('a' * 15), isFalse);
    expect(valid('a' * 15 + ' '), isTrue);
    expect(valid(' ' * 15), isFalse);
    expect(valid('a' * 15 + '\u0000'), isFalse);
  });

  test('confirmation compares the original strings exactly', () {
    final next = 'س' * 15 + ' ';
    expect(PasswordChangeInput.confirmed(next, next), isTrue);
    expect(PasswordChangeInput.confirmed(next, next.trim()), isFalse);
    expect(PasswordChangeInput.confirmed('', ''), isFalse);
  });
}
