import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../domain/patient_auth_repository.dart';
import 'login_cubit.dart';
import 'login_state.dart';
import 'patient_login_style.dart';

/// The caller owns navigation and retains the original destination across retries.
class PatientLoginPage extends StatelessWidget {
  const PatientLoginPage({
    super.key,
    required this.repository,
    required this.onAuthenticated,
    required this.onGuest,
    required this.onBack,
    required this.onHelp,
    this.returnMessage,
  });

  final PatientAuthRepository repository;
  final VoidCallback onAuthenticated, onGuest, onBack, onHelp;
  final String? returnMessage;

  @override
  Widget build(BuildContext context) => BlocProvider(
    create: (_) => LoginCubit(repository),
    child: Directionality(
      textDirection: TextDirection.rtl,
      child: _LoginForm(this),
    ),
  );
}

class _LoginForm extends StatefulWidget {
  const _LoginForm(this.page);
  final PatientLoginPage page;

  @override
  State<_LoginForm> createState() => _LoginFormState();
}

class _LoginFormState extends State<_LoginForm> {
  final _phone = TextEditingController();
  final _password = TextEditingController();
  bool _hidden = true;
  Timer? _cooldown;

  @override
  void dispose() {
    _cooldown?.cancel();
    _phone.dispose();
    _password.dispose();
    super.dispose();
  }

  void _listen(BuildContext context, LoginState state) {
    if (state is! LoginCompleted) return;
    final result = state.result;
    if (result is LoginSucceeded) {
      _password.clear();
      widget.page.onAuthenticated();
    } else if (result is LoginRateLimited && result.retryAfter != null) {
      _cooldown = Timer(
        result.retryAfter!,
        () => setState(() => _cooldown = null),
      );
    }
  }

  void _submit() {
    if (_cooldown != null) return;
    FocusScope.of(context).unfocus();
    context.read<LoginCubit>().submit(
      phone: _phone.text,
      password: _password.text,
    );
  }

  @override
  Widget build(BuildContext context) => BlocConsumer<LoginCubit, LoginState>(
    listener: _listen,
    builder: (context, state) {
      final busy = state is LoginSubmitting;
      final result = state is LoginCompleted ? state.result : null;
      final locked = busy || result is LoginSucceeded;
      final page = widget.page;
      final scaffold = Scaffold(
        backgroundColor: PatientLoginStyle.background,
        body: SafeArea(
          child: Stack(
            children: [
              const Positioned(
                top: -144,
                left: -80,
                child: CircleAvatar(
                  radius: 144,
                  backgroundColor: Color(0x335EEAD4),
                ),
              ),
              SingleChildScrollView(
                padding: const EdgeInsets.all(16),
                child: Center(
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 416),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            BackButton(
                              onPressed: () {
                                if (!locked &&
                                    context.read<LoginCubit>().state
                                        is! LoginSubmitting) {
                                  page.onBack();
                                }
                              },
                              color: PatientLoginStyle.deepNavy,
                            ),
                            Flexible(
                              child: TextButton(
                                onPressed: locked ? null : page.onGuest,
                                child: Text('المتابعة كزائر', style: _link),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 16),
                        Center(
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(8),
                            child: Image.asset(
                              PatientLoginStyle.logo,
                              width: PatientLoginStyle.logoWidth,
                              height: 96,
                              semanticLabel: 'مواعيدي',
                            ),
                          ),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          'أهلاً بك',
                          textAlign: TextAlign.center,
                          style: PatientLoginStyle.title.copyWith(
                            color: PatientLoginStyle.deepNavy,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          'سجّل دخولك لتأكيد موعدك ومتابعة حجوزاتك',
                          textAlign: TextAlign.center,
                          style: PatientLoginStyle.description.copyWith(
                            color: PatientLoginStyle.primaryDark,
                          ),
                        ),
                        if (page.returnMessage case final message?) ...[
                          const SizedBox(height: 16),
                          _notice(message, error: false),
                        ],
                        const SizedBox(height: 16),
                        _card(state, result, locked),
                        const SizedBox(height: 16),
                        Wrap(
                          alignment: WrapAlignment.center,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            Text(
                              'تحتاج مساعدة؟',
                              style: PatientLoginStyle.helper.copyWith(
                                color: PatientLoginStyle.secondaryText,
                              ),
                            ),
                            TextButton(
                              onPressed: locked ? null : page.onHelp,
                              child: Text('المساعدة والسياسات', style: _link),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      );
      // The request includes secure storage. Only the success callback may
      // complete the route while the session is being established.
      return PopScope(canPop: !locked, child: scaffold);
    },
  );

  static final _link = PatientLoginStyle.button.copyWith(
    color: PatientLoginStyle.primaryDark,
  );

  Widget _notice(String message, {bool error = true}) => Semantics(
    liveRegion: error,
    child: Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: error
            ? PatientLoginStyle.errorContainer
            : const Color(0x150D9488),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: error ? PatientLoginStyle.error : PatientLoginStyle.primary,
        ),
      ),
      child: Row(
        children: [
          Icon(
            error ? Icons.error_outline : Icons.history,
            size: 20,
            color: error
                ? PatientLoginStyle.error
                : PatientLoginStyle.primaryDark,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              message,
              style: PatientLoginStyle.helper.copyWith(
                color: PatientLoginStyle.deepNavy,
              ),
            ),
          ),
        ],
      ),
    ),
  );

  String? _message(LoginState state, LoginResult? result) {
    if (state is LoginUnexpectedFailure) {
      return 'تعذّر تسجيل الدخول. حاول مرة أخرى.';
    }
    return switch (result) {
      LoginRejected() => 'تعذّر تسجيل الدخول بهذه البيانات.',
      LoginOffline() =>
        'تعذّر الاتصال بالشبكة. تحقق من الاتصال وحاول مرة أخرى.',
      LoginTimedOut() => 'انتهت مهلة الاتصال. حاول مرة أخرى.',
      LoginRateLimited(:final retryAfter) =>
        _cooldown != null && retryAfter != null
            ? 'محاولات كثيرة. مهلة إعادة المحاولة ${(retryAfter.inMilliseconds / 1000).ceil()} ثانية.'
            : 'محاولات كثيرة. يمكنك إعادة المحاولة بعد زوال التقييد.',
      LoginValidationFailed(:final phone, :final password)
          when phone.isEmpty && password.isEmpty =>
        'راجع بيانات الدخول.',
      _ => null,
    };
  }

  Widget _card(LoginState state, LoginResult? result, bool locked) {
    final local = state is LoginInvalidInput ? state : null;
    final fields = result is LoginValidationFailed ? result : null;
    final phoneError = switch (local?.phone) {
      PhoneError.required => 'أدخل رقم الهاتف.',
      PhoneError.invalid => 'أدخل رقم الهاتف بالصيغة الدولية.',
      null => fields?.phone.join('\n'),
    };
    final passwordError = switch (local?.password) {
      PasswordError.required => 'أدخل كلمة المرور.',
      PasswordError.tooLong => 'الحد الأقصى لكلمة المرور 255 حرفًا.',
      null => fields?.password.join('\n'),
    };
    final submit = locked || _cooldown != null ? null : _submit;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: PatientLoginStyle.surface,
        border: Border.all(color: PatientLoginStyle.borderSubtle),
        borderRadius: BorderRadius.circular(24),
        boxShadow: const [
          BoxShadow(
            color: Color(0x100F172A),
            blurRadius: 12,
            offset: Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (_message(state, result) case final message?) ...[
            _notice(message),
            const SizedBox(height: 16),
          ],
          _label('رقم الهاتف'),
          ValueListenableBuilder(
            valueListenable: _phone,
            builder: (_, value, _) => TextField(
              controller: _phone,
              enabled: !locked,
              textDirection: TextDirection.ltr,
              textAlign: TextAlign.left,
              keyboardType: TextInputType.phone,
              textInputAction: TextInputAction.next,
              style: PatientLoginStyle.input,
              decoration:
                  _decoration(
                    '77X XXX XXX',
                    Icons.phone_outlined,
                    phoneError,
                  ).copyWith(
                    hintTextDirection: TextDirection.ltr,
                    suffixIcon: value.text.startsWith('+')
                        ? null
                        : Center(
                            widthFactor: 1,
                            child: Padding(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                              ),
                              child: Text(
                                '+967',
                                textDirection: TextDirection.ltr,
                                style: _link,
                              ),
                            ),
                          ),
                    suffixIconConstraints: const BoxConstraints(minHeight: 48),
                  ),
            ),
          ),
          const SizedBox(height: 4),
          Text(
            'أدخل رقمًا يمنيًا أو رقمًا دوليًا يبدأ بـ +',
            style: PatientLoginStyle.helper.copyWith(
              color: PatientLoginStyle.secondaryText,
            ),
          ),
          const SizedBox(height: 16),
          _label('كلمة المرور'),
          TextField(
            controller: _password,
            enabled: !locked,
            obscureText: _hidden,
            autocorrect: false,
            enableSuggestions: false,
            keyboardType: TextInputType.visiblePassword,
            textInputAction: TextInputAction.done,
            onSubmitted: (_) => submit?.call(),
            style: PatientLoginStyle.input,
            decoration:
                _decoration(
                  'أدخل كلمة المرور',
                  Icons.lock_outline,
                  passwordError,
                ).copyWith(
                  suffixIcon: IconButton(
                    tooltip: _hidden
                        ? 'إظهار كلمة المرور'
                        : 'إخفاء كلمة المرور',
                    onPressed: locked
                        ? null
                        : () => setState(() => _hidden = !_hidden),
                    icon: Icon(
                      _hidden
                          ? Icons.visibility_outlined
                          : Icons.visibility_off_outlined,
                    ),
                  ),
                ),
          ),
          const SizedBox(height: 16),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: PatientLoginStyle.primaryDark,
              foregroundColor: PatientLoginStyle.surface,
              minimumSize: const Size(0, 48),
              shape: const StadiumBorder(),
              textStyle: PatientLoginStyle.button,
            ),
            onPressed: submit,
            child: state is LoginSubmitting
                ? const SizedBox.square(
                    dimension: 22,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      semanticsLabel: 'جارٍ تسجيل الدخول',
                      color: PatientLoginStyle.primaryDark,
                    ),
                  )
                : const Text('تسجيل الدخول'),
          ),
        ],
      ),
    );
  }

  Widget _label(String label) => Padding(
    padding: const EdgeInsets.only(bottom: 4),
    child: Text(
      label,
      style: PatientLoginStyle.fieldLabel.copyWith(
        color: PatientLoginStyle.deepNavy,
      ),
    ),
  );

  InputDecoration _decoration(String hint, IconData icon, String? error) {
    OutlineInputBorder border(Color color) => OutlineInputBorder(
      borderRadius: BorderRadius.circular(16),
      borderSide: BorderSide(color: color),
    );
    return InputDecoration(
      hintText: hint,
      hintStyle: PatientLoginStyle.input.copyWith(
        color: PatientLoginStyle.secondaryText,
      ),
      prefixIcon: Icon(icon, size: 20),
      prefixIconColor: PatientLoginStyle.secondaryText,
      constraints: const BoxConstraints(minHeight: 48),
      contentPadding: const EdgeInsets.symmetric(vertical: 12),
      enabledBorder: border(PatientLoginStyle.border),
      focusedBorder: border(PatientLoginStyle.primary),
      errorBorder: border(PatientLoginStyle.error),
      focusedErrorBorder: border(PatientLoginStyle.error),
      error: error == null || error.isEmpty
          ? null
          : Semantics(
              liveRegion: true,
              child: Text(
                error,
                style: PatientLoginStyle.helper.copyWith(
                  color: PatientLoginStyle.error,
                ),
              ),
            ),
    );
  }
}
