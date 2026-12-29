import 'package:flutter_test/flutter_test.dart';
import 'package:medical/features/authentication/domain/registration_input.dart';

void main() {
  test('rejects PCRE whitespace only and preserves meaningful spaces', () {
    final valid = RegistrationInput.validPassword;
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
    expect(RegistrationInput.matches(raw, raw), isTrue);
    expect(RegistrationInput.matches(raw, raw.trim()), isFalse);
  });

  test('name limits count Unicode code points after trimming', () {
    expect(RegistrationInput.name('  أ  '), 'أ');
    expect(RegistrationInput.name('   '), isNull);
    expect(RegistrationInput.name('😀' * 150), '😀' * 150);
    expect(RegistrationInput.name('أ' * 151), isNull);
  });

  test(
    'registration accepts exactly nine local ASCII digits starting with 7',
    () {
      expect(RegistrationInput.phone('700000001'), '+967700000001');
      for (final invalid in [
        '+967700000001',
        '700000001 ',
        '700000001\n',
        '٧٠٠٠٠٠٠٠١',
        '800000001',
        '70000000',
        '7000000001',
      ]) {
        expect(RegistrationInput.phone(invalid), isNull);
      }
    },
  );

  test('password limits use code points and UTF-8 bytes independently', () {
    expect(RegistrationInput.validPassword('😀' * 14), isFalse);
    expect(RegistrationInput.validPassword('😀' * 15), isTrue);
    expect(RegistrationInput.validPassword('أ' * 36), isTrue);
    expect(RegistrationInput.validPassword('${'أ' * 36}x'), isFalse);
    expect(RegistrationInput.validPassword('${'a' * 15}\u0000'), isFalse);
  });

  test('confirmation preserves whitespace and Unicode exactly', () {
    final raw = ' ${'a' * 13} ';
    expect(RegistrationInput.validPassword(raw), isTrue);
    expect(RegistrationInput.matches(raw, raw), isTrue);
    expect(RegistrationInput.matches(raw, raw.trim()), isFalse);
  });
}
