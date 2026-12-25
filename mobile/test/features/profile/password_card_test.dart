import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:medical/features/profile/domain/password_repository.dart';
import 'package:medical/features/profile/presentation/password_change_card.dart';
import 'package:medical/features/profile/presentation/password_cubit.dart';

class Fake implements PasswordRepository {
  int calls = 0;
  final done = Completer<PasswordResult>();
  @override
  Future<PasswordResult> change({
    required String current,
    required String next,
    required String confirmation,
  }) {
    calls++;
    return done.future;
  }
}

void main() {
  final next = 'س' * 15;
  test('invalid confirmation and duplicate submission', () async {
    final repo = Fake();
    final c = PasswordCubit(repo);
    await c.submit('x', next, '');
    expect(c.state.result!.fields, {'password_confirmation'});
    expect(repo.calls, 0);
    final first = c.submit('x', next, next);
    await c.submit('x', next, next);
    expect(repo.calls, 1);
    repo.done.complete(const PasswordResult(PasswordOutcome.changed));
    await first;
    expect(c.blocked, isTrue);
    await c.close();
  });
  testWidgets('429 countdown does not replay', (t) async {
    final repo = Fake();
    final c = PasswordCubit(repo);
    repo.done.complete(
      const PasswordResult(PasswordOutcome.limited, retryAfter: 2),
    );
    await c.submit('x', next, next);
    await t.pump(const Duration(seconds: 1));
    expect(c.blocked, isTrue);
    await t.pump(const Duration(seconds: 1));
    expect(c.blocked, isFalse);
    expect(repo.calls, 1);
    await c.close();
  });
  for (final outcome in [
    PasswordOutcome.changed,
    PasswordOutcome.invalid,
    PasswordOutcome.expired,
  ]) {
    testWidgets('masked input and session handling $outcome', (t) async {
      final repo = Fake();
      PasswordOutcome? seen;
      await t.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: ListView(
              children: [
                PasswordChangeCard(
                  repository: repo,
                  onSessionResult: (v) => seen = v,
                ),
              ],
            ),
          ),
        ),
      );
      final fields = find.byType(TextField);
      expect(fields, findsNWidgets(3));
      for (var i = 0; i < 3; i++) {
        expect(t.widget<TextField>(fields.at(i)).obscureText, isTrue);
        await t.enterText(fields.at(i), i == 0 ? 'x' : next);
      }
      final button = find.byType(FilledButton);
      await t.ensureVisible(button);
      await t.tap(button);
      await t.pump();
      repo.done.complete(
        PasswordResult(
          outcome,
          fields: outcome == PasswordOutcome.invalid
              ? {'current_password'}
              : {},
        ),
      );
      await t.pumpAndSettle();
      if (outcome == PasswordOutcome.invalid) {
        expect(seen, isNull);
        expect(find.text('تحقق من كلمة المرور الحالية.'), findsOneWidget);
      } else {
        expect(seen, outcome);
        for (final f in t.widgetList<TextField>(fields)) {
          expect(f.controller!.text, isEmpty);
        }
      }
    });
  }
}
