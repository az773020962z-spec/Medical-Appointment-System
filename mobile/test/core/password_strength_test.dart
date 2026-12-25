import 'package:flutter_test/flutter_test.dart';
import 'package:medical/core/security/password_strength.dart';
import 'package:medical/features/authentication/domain/registration_input.dart';

void main() {
  test(
    'decorations, years, keyboard columns and familiar phrases stay weak',
    () {
      for (final sample in [
        ['كَلِمَةُ', 'المـرور', '٢٠٢٦'].join(' '),
        ['بسم', 'الله', 'الرحمن', 'الرحيم'].join(' '),
        ['Sunflower', '2026', '!!'].join(),
        '${'GardeniaLake' * 2}!9',
        ['1qaz', '2wsx', '3edc', '4rfv'].join(),
        'Raincloud${'!' * 5}123',
        ['Blueberry', '1999!!'].join(' '),
      ]) {
        expect(assessStrength(sample).level, Strength.weak);
      }
    },
  );
  test('short input gets useful guidance without an invented repetition', () {
    expect(assessStrength('ز').tip, isNot(contains('التكرار')));
    expect(assessStrength('تجربة' * 8).limit, isNotNull);
  });

  test('empty and common guesses, repeats and sequences', () {
    expect(assessStrength('').level, Strength.empty);
    for (final sample in [
      'password${'!' * 8}',
      'كلمة المرور${'١' * 5}',
      'س' * 20,
      'abcdefg' * 3,
      '1234567890' * 2,
      'abcdefghijklmnop',
      'ابتثجحخدذرزسشصضط',
      'poiuytrewq'
          '12345',
      '١٢٣٤٥٦٧٨٩' * 2,
      'abc' * 6 + 'abc',
    ]) {
      expect(assessStrength(sample).level, Strength.weak);
    }
  });
  test('different strengths and long multilingual phrases', () {
    expect(assessStrength('نوافذ بحر شتاء').level, Strength.fair);
    expect(assessStrength('قمر شتاء رصيفان').level, Strength.strong);
    expect(
      assessStrength(
        ['مفتاح', 'بحيرة', 'نخيل', 'زمرد', 'سحاب'].join(' '),
      ).level,
      Strength.veryStrong,
    );
  });
  test('limits use code points and UTF-8 bytes, not score', () {
    expect(assessStrength('🌿' * 14).limit, isNotNull);
    for (final raw in ['🌿' * 15, 'س' * 36, ' ' * 2 + 'س' * 13, 'a' * 72]) {
      expect(assessStrength(raw).limit, isNull);
      expect(assessStrength(raw).level, Strength.weak);
      expect(RegistrationInput.validPassword(raw), isTrue);
      expect(RegistrationInput.matches(raw, '$raw '), isFalse);
    }
    for (final raw in ['س' * 36 + 'a', '🌿' * 19, 'a' * 10000]) {
      expect(assessStrength(raw).limit, isNotNull);
      expect(RegistrationInput.validPassword(raw), isFalse);
    }
  });
}
