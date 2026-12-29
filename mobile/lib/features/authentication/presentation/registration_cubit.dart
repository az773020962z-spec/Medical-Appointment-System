import 'dart:async';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../domain/patient_auth_repository.dart';
import '../domain/patient_registration_repository.dart';
import '../domain/registration_input.dart';
import 'registration_state.dart';

class RegistrationCubit extends Cubit<RegistrationState> {
  RegistrationCubit(this._repository) : super(const RegistrationState());
  final PatientRegistrationRepository _repository;
  Timer? _timer;

  Future<void> submit({
    required String name,
    required String phone,
    required String password,
    required String confirmation,
  }) async {
    if (isClosed || !state.canSubmit) return;
    final fullName = RegistrationInput.name(name);
    final international = RegistrationInput.phone(phone);
    final errors = {
      if (fullName == null) 'full_name': 'أدخل اسمًا من 1 إلى 150 محرفًا.',
      if (international == null) 'phone': 'أدخل 9 أرقام إنجليزية تبدأ بـ 7.',
      if (!RegistrationInput.validPassword(password))
        'password': 'استخدم 15 محرفًا على الأقل وبحد أقصى 72 بايت.',
      if (confirmation.isEmpty ||
          !RegistrationInput.matches(password, confirmation))
        'password_confirmation': 'أعد إدخال كلمة المرور نفسها.',
    };
    if (fullName == null || international == null || errors.isNotEmpty) {
      emit(RegistrationState(errors: Map.unmodifiable(errors)));
      return;
    }
    emit(const RegistrationState(phase: RegistrationPhase.submitting));
    final RegistrationResult result;
    try {
      result = await _repository.registerAndLogin(
        fullName: fullName,
        phone: international,
        password: password,
        confirmation: confirmation,
      );
    } catch (_) {
      if (!isClosed) {
        emit(
          const RegistrationState(
            message: 'تعذّر إتمام الطلب. تحقّق من الجلسة قبل المحاولة مجددًا.',
          ),
        );
      }
      return;
    }
    if (isClosed) return;
    switch (result) {
      case AccountCreated(loginResult: LoginSucceeded()):
        emit(const RegistrationState(phase: RegistrationPhase.authenticated));
      case AccountCreated(:final loginResult):
        _wait(
          loginResult is LoginRateLimited ? loginResult.retryAfter : null,
          RegistrationPhase.loginRequired,
          'تم إنشاء الحساب. تعذّر الدخول التلقائي، سجّل الدخول للمتابعة.',
        );
      case PhoneAlreadyRegistered():
        emit(
          const RegistrationState(errors: {'phone': 'رقم الهاتف مسجل مسبقًا.'}),
        );
      case RegistrationInvalid(:final fields):
        emit(
          RegistrationState(
            errors: Map.unmodifiable({
              for (final e in fields.entries) e.key: e.value.join('\n'),
            }),
            message: 'راجع بيانات التسجيل.',
          ),
        );
      case RegistrationLimited(:final retryAfter):
        _wait(
          retryAfter,
          RegistrationPhase.editing,
          'تجاوزت عدد المحاولات. حاول لاحقًا.',
        );
      case RegistrationUnconfirmed():
        emit(
          const RegistrationState(
            message:
                'لم يتأكد إنشاء الحساب. جرّب تسجيل الدخول قبل إعادة التسجيل.',
          ),
        );
    }
  }

  void _wait(Duration? delay, RegistrationPhase phase, String message) {
    final waiting = delay != null && delay > Duration.zero;
    emit(
      RegistrationState(
        phase: phase,
        message: waiting ? '$message انتظر ${delay.inSeconds} ثانية.' : message,
        waiting: waiting,
      ),
    );
    if (waiting) {
      _timer = Timer(
        delay,
        () => emit(
          RegistrationState(
            phase: phase,
            message: phase == RegistrationPhase.loginRequired ? message : null,
          ),
        ),
      );
    }
  }

  @override
  Future<void> close() {
    _timer?.cancel();
    return super.close();
  }
}
