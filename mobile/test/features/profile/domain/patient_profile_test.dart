import 'package:flutter_test/flutter_test.dart';
import 'package:medical/features/profile/domain/patient_profile.dart';

void main() {
  test('name is trimmed before checking Unicode length', () {
    expect(ProfileName.parse('  س  ')?.value, 'س');
    expect(ProfileName.parse(' \t '), isNull);
    final limit = '𐐀' * 150;
    expect(ProfileName.parse(' $limit ')?.value, limit);
    expect(ProfileName.parse('$limitس'), isNull);
  });

  const original = PatientProfile(
    id: 'a',
    fullName: 'قبل',
    phone: '+12025550123',
  );
  test('rename keeps the same account phone and uses the server name', () {
    final saved = original.afterRename(accountId: 'a', savedName: 'بعد');
    expect(saved?.fullName, 'بعد');
    expect(saved?.phone, original.phone);
    expect(original.fullName, 'قبل');
  });

  test('rejects stale or incomplete updates and does not invent a phone', () {
    expect(original.afterRename(accountId: 'b', savedName: 'بعد'), isNull);
    expect(original.afterRename(accountId: 'a', savedName: ' '), isNull);
    const legacy = PatientProfile(id: 'b', fullName: 'قبل');
    expect(legacy.afterRename(accountId: 'b', savedName: 'بعد')!.phone, isNull);
  });
}
