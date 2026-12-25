import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/features/profile/domain/patient_profile.dart';
import 'package:medical/features/profile/domain/profile_repository.dart';
import 'package:medical/features/profile/presentation/patient_profile_page.dart';
import 'package:medical/features/profile/presentation/profile_cubit.dart';

class Fake implements ProfileRepository {
  int calls = 0;
  ProfileFailure? error;
  final saved = Completer<PatientProfile>();
  static const user = PatientProfile(
    id: 'a',
    fullName: 'سعيد',
    phone: '+12025550123',
  );
  @override
  Future<PatientProfile> load() async {
    if (error != null) throw error!;
    return user;
  }

  @override
  Future<PatientProfile> rename(PatientProfile profile, ProfileName name) {
    calls++;
    return saved.future;
  }
}

void main() {
  test(
    'invalid name, duplicate guard and mandatory reload after lost PATCH',
    () async {
      final fake = Fake();
      final c = ProfileCubit(fake);
      await c.load();
      await c.save(' ');
      expect(c.state.failure, ProfileFailure.invalidName);
      final first = c.save('جديد');
      await c.save('جديد');
      expect(fake.calls, 1);
      fake.saved.completeError(ProfileFailure.unavailable);
      await first;
      expect(c.state.profile, isNull);
      await c.save('جديد');
      expect(fake.calls, 1);
      await c.load();
      expect(c.state.profile, Fake.user);
      await c.close();
    },
  );
  testWidgets('overview, edit, readonly phone and confirmed save', (t) async {
    final fake = Fake();
    await t.pumpWidget(
      MaterialApp(
        home: PatientProfilePage(
          repository: fake,
          onLogout: () {},
          onSessionFailure: (_) => fail('session'),
        ),
      ),
    );
    await t.pumpAndSettle();
    expect(find.text('سعيد'), findsOneWidget);
    await t.tap(find.text('تعديل'));
    await t.pumpAndSettle();
    final inputs = find.byType(TextField);
    expect(t.widget<TextField>(inputs.last).readOnly, isTrue);
    await t.enterText(inputs.first, 'جديد');
    await t.pump();
    final button = find.text('حفظ التغييرات');
    await t.ensureVisible(button);
    await t.tap(button);
    await t.pump();
    expect(fake.calls, 1);
    fake.saved.complete(
      Fake.user.afterRename(accountId: 'a', savedName: 'جديد')!,
    );
    await t.pumpAndSettle();
    expect(find.text('تم حفظ التغييرات بنجاح'), findsOneWidget);
    expect(find.text('+12025550123'), findsOneWidget);
  });
  testWidgets('session failure goes to host without profile', (t) async {
    ProfileFailure? seen;
    await t.pumpWidget(
      MaterialApp(
        home: PatientProfilePage(
          repository: Fake()..error = ProfileFailure.expired,
          onLogout: () {},
          onSessionFailure: (f) => seen = f,
        ),
      ),
    );
    await t.pumpAndSettle();
    expect(seen, ProfileFailure.expired);
    expect(find.byType(TextField), findsNothing);
  });
}
