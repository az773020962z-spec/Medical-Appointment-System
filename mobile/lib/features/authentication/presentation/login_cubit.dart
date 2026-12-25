import 'package:flutter_bloc/flutter_bloc.dart';

import '../domain/patient_auth_repository.dart';
import 'login_state.dart';

class LoginCubit extends Cubit<LoginState> {
  LoginCubit(this._repository) : super(const LoginInitial());

  final PatientAuthRepository _repository;
  static final _international = RegExp(r'^\+[1-9][0-9]{1,14}$');
  // Laravel's required rule rejects whitespace-only strings. Never alter the input.
  static final _blank = RegExp(r'^[ \t\n\r\x00\x0B]*$');

  Future<void> submit({required String phone, required String password}) async {
    if (isClosed || state is LoginSubmitting) return;

    final number = phone.startsWith('+') ? phone : '+967$phone';
    PhoneError? phoneError;
    if (phone.isEmpty) {
      phoneError = PhoneError.required;
    } else if (!_international.hasMatch(number)) {
      phoneError = PhoneError.invalid;
    }

    PasswordError? passwordError;
    if (_blank.hasMatch(password)) {
      passwordError = PasswordError.required;
    } else if (password.runes.length > 255) {
      passwordError = PasswordError.tooLong;
    }

    if (phoneError != null || passwordError != null) {
      emit(LoginInvalidInput(phone: phoneError, password: passwordError));
      return;
    }

    emit(const LoginSubmitting());
    final LoginResult result;
    try {
      result = await _repository.login(phone: number, password: password);
    } on Exception {
      if (!isClosed) emit(const LoginUnexpectedFailure());
      return;
    }
    if (!isClosed) emit(LoginCompleted(result));
  }
}
