import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../../core/widgets/password_strength_indicator.dart';

import 'patient_login_style.dart';
import 'registration_cubit.dart';
import 'registration_state.dart';

class RegistrationCard extends StatefulWidget {
  const RegistrationCard({super.key, required this.state});
  final RegistrationState state;
  @override
  State<RegistrationCard> createState() => _RegistrationCardState();
}

class _RegistrationCardState extends State<RegistrationCard> {
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  final _confirmation = TextEditingController();
  final _visible = <String>{};
  @override
  void dispose() {
    for (final controller in [_name, _phone, _password, _confirmation]) {
      controller.dispose();
    }
    super.dispose();
  }

  void _submit() {
    FocusScope.of(context).unfocus();
    context.read<RegistrationCubit>().submit(
      name: _name.text,
      phone: _phone.text,
      password: _password.text,
      confirmation: _confirmation.text,
    );
  }

  Widget _field(
    String key,
    String label,
    String hint,
    TextEditingController controller,
  ) {
    final phone = key == 'phone';
    final secret = key.startsWith('password');
    final visible = _visible.contains(key);
    final enabled = widget.state.phase == RegistrationPhase.editing;
    final border = OutlineInputBorder(
      borderRadius: BorderRadius.circular(16),
      borderSide: const BorderSide(color: PatientLoginStyle.border),
    );
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(label, style: PatientLoginStyle.fieldLabel),
        const SizedBox(height: 4),
        TextField(
          controller: controller,
          enabled: enabled,
          style: PatientLoginStyle.input,
          keyboardType: phone
              ? TextInputType.phone
              : secret
              ? TextInputType.visiblePassword
              : TextInputType.name,
          textDirection: phone || secret
              ? TextDirection.ltr
              : TextDirection.rtl,
          obscureText: secret && !visible,
          autocorrect: !secret,
          enableSuggestions: !secret,
          textInputAction: controller == _confirmation
              ? TextInputAction.done
              : TextInputAction.next,
          onSubmitted: controller == _confirmation ? (_) => _submit() : null,
          decoration: InputDecoration(
            contentPadding: const EdgeInsets.symmetric(
              horizontal: 12,
              vertical: 12,
            ),
            hintText: hint,
            hintTextDirection: phone ? TextDirection.ltr : TextDirection.rtl,
            hintStyle: PatientLoginStyle.input.copyWith(
              color: PatientLoginStyle.secondaryText,
            ),
            errorText: widget.state.errors[key],
            errorMaxLines: 6,
            helperMaxLines: 4,
            helperText: phone ? 'رقم يمني مكون من 9 أرقام يبدأ بـ 7' : null,
            helperStyle: PatientLoginStyle.helper.copyWith(
              color: PatientLoginStyle.secondaryText,
            ),
            border: border,
            enabledBorder: border,
            focusedBorder: border.copyWith(
              borderSide: const BorderSide(color: PatientLoginStyle.primary),
            ),
            prefixIcon: phone || secret
                ? Icon(
                    phone ? Icons.phone_outlined : Icons.lock_outline,
                    color: PatientLoginStyle.primaryDark,
                    size: 20,
                  )
                : null,
            suffixIcon: phone
                ? const Center(
                    widthFactor: 1,
                    heightFactor: 1,
                    child: Text(
                      '+967',
                      textDirection: TextDirection.ltr,
                      style: PatientLoginStyle.helper,
                    ),
                  )
                : secret
                ? IconButton(
                    tooltip: visible ? 'إخفاء $label' : 'إظهار $label',
                    onPressed: enabled
                        ? () => setState(() {
                            if (!_visible.add(key)) _visible.remove(key);
                          })
                        : null,
                    icon: Icon(
                      visible
                          ? Icons.visibility_off_outlined
                          : Icons.visibility_outlined,
                    ),
                  )
                : null,
          ),
        ),
        // التقدير إرشادي للحقل الأصلي فقط. يظل قبول التسجيل من مسؤولية Cubit.
        if (key == 'password') PasswordStrengthIndicator(controller: _password),
        const SizedBox(height: 16),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final state = widget.state;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: PatientLoginStyle.surface,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: PatientLoginStyle.borderSubtle),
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
          _field('full_name', 'الاسم الكامل', 'أدخل اسمك الكامل', _name),
          _field('phone', 'رقم الهاتف', '77X XXX XXX', _phone),
          _field('password', 'كلمة المرور', 'أدخل كلمة المرور', _password),
          _field(
            'password_confirmation',
            'تأكيد كلمة المرور',
            'أعد إدخال كلمة المرور',
            _confirmation,
          ),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xfff1f5f9),
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(
                  Icons.verified_user_outlined,
                  color: PatientLoginStyle.primaryDark,
                  size: 18,
                ),
                SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'تفعيل مباشر للحساب دون الحاجة لرمز تحقق OTP. بإنشاء الحساب فإنك توافق على سياسة الخصوصية.',
                    style: PatientLoginStyle.helper,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: PatientLoginStyle.primaryDark,
              minimumSize: const Size(0, 48),
              textStyle: PatientLoginStyle.button,
            ),
            onPressed: state.canSubmit ? _submit : null,
            child: state.phase == RegistrationPhase.submitting
                ? const SizedBox.square(
                    dimension: 22,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      semanticsLabel: 'جارٍ إنشاء الحساب',
                    ),
                  )
                : const Text('إنشاء حساب'),
          ),
        ],
      ),
    );
  }
}
