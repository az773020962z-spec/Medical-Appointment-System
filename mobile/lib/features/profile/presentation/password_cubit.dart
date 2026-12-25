import 'dart:async';
import 'package:flutter_bloc/flutter_bloc.dart';
import '../domain/password_change_input.dart';
import '../domain/password_repository.dart';

typedef PasswordState = ({bool busy, PasswordResult? result, int remaining});

class PasswordCubit extends Cubit<PasswordState> {
  PasswordCubit(this.repository)
    : super((busy: false, result: null, remaining: 0));
  final PasswordRepository repository;
  Timer? _timer;
  bool get blocked =>
      state.busy ||
      state.remaining > 0 ||
      switch (state.result?.outcome) {
        null || PasswordOutcome.invalid || PasswordOutcome.unknown => false,
        PasswordOutcome.limited => state.result!.retryAfter == null,
        _ => true,
      };
  Future<void> submit(String current, String next, String confirmation) async {
    if (isClosed || blocked) return;
    final invalid = {
      if (!PasswordChangeInput.validCurrent(current)) 'current_password',
      if (!PasswordChangeInput.validNew(current: current, next: next))
        'password',
      if (!PasswordChangeInput.confirmed(next, confirmation))
        'password_confirmation',
    };
    if (invalid.isNotEmpty) {
      emit((
        busy: false,
        result: PasswordResult(PasswordOutcome.invalid, fields: invalid),
        remaining: 0,
      ));
      return;
    }
    emit((busy: true, result: null, remaining: 0));
    final result = await repository.change(
      current: current,
      next: next,
      confirmation: confirmation,
    );
    if (isClosed) return;
    final seconds = result.retryAfter ?? 0;
    emit((busy: false, result: result, remaining: seconds));
    if (seconds > 0) {
      _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
        final left = seconds - timer.tick;
        if (left <= 0) timer.cancel();
        if (!isClosed) {
          emit((
            busy: false,
            result: left <= 0 ? null : result,
            remaining: left <= 0 ? 0 : left,
          ));
        }
      });
    }
  }

  @override
  Future<void> close() {
    _timer?.cancel();
    return super.close();
  }
}
