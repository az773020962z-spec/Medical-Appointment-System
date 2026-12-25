import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../../core/widgets/password_strength_indicator.dart';
import '../domain/password_repository.dart';
import 'password_cubit.dart';

/// The host opens Login only after handling the session outcome.
class PasswordChangeCard extends StatefulWidget {
  const PasswordChangeCard({
    super.key,
    required this.repository,
    required this.onSessionResult,
    this.onBusy,
  });

  /// نبلّغ شاشة الحساب بحالة الطلب فقط كي تمنع الحفظ والخروج المتزامنين.
  final ValueChanged<bool>? onBusy;
  final PasswordRepository repository;
  final ValueChanged<PasswordOutcome> onSessionResult;
  @override
  State<PasswordChangeCard> createState() => _PasswordChangeCardState();
}

class _PasswordChangeCardState extends State<PasswordChangeCard> {
  final fields = List.generate(3, (_) => TextEditingController());
  final hidden = [true, true, true];
  static const labels = [
    'كلمة المرور الحالية',
    'كلمة المرور الجديدة',
    'تأكيد كلمة المرور الجديدة',
  ];
  static const keys = ['current_password', 'password', 'password_confirmation'];
  static const errors = [
    'تحقق من كلمة المرور الحالية.',
    'اختر كلمة مختلفة من 15 محرفًا على الأقل و72 بايتًا كحد أقصى.',
    'تأكيد كلمة المرور غير مطابق.',
  ];
  @override
  void dispose() {
    for (final field in fields) {
      field.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => BlocProvider(
    create: (_) => PasswordCubit(widget.repository),
    child: BlocConsumer<PasswordCubit, PasswordState>(
      listenWhen: (old, s) => old.busy != s.busy,
      listener: (_, s) {
        widget.onBusy?.call(s.busy);
        if (s.busy) return;
        final outcome = s.result!.outcome;
        if (outcome != PasswordOutcome.invalid) {
          for (final field in fields) {
            field.clear();
          }
          hidden.fillRange(0, 3, true);
        }
        if (outcome != PasswordOutcome.invalid &&
            outcome != PasswordOutcome.limited &&
            outcome != PasswordOutcome.unknown) {
          widget.onSessionResult(outcome);
        }
      },
      builder: (context, s) {
        final cubit = context.read<PasswordCubit>();
        final message = switch (s.result?.outcome) {
          PasswordOutcome.changed =>
            'تم تغيير كلمة المرور. سجّل الدخول مجددًا.',
          PasswordOutcome.expired => 'انتهت الجلسة. سجّل الدخول مجددًا.',
          PasswordOutcome.changedSession => 'تغيّرت الجلسة. أعد فتح حسابك.',
          PasswordOutcome.cleanupFailed =>
            'تعذّر حذف الجلسة محليًا. أعد محاولة الخروج.',
          PasswordOutcome.verifyLater =>
            'تعذّر تأكيد التغيير. تحقّق من الجلسة قبل المحاولة.',
          PasswordOutcome.unknown =>
            'لم يتأكد تغيير كلمة المرور. الجلسة ما زالت نشطة.',
          PasswordOutcome.limited =>
            s.remaining > 0
                ? 'أعد المحاولة بعد ${s.remaining} ثانية.'
                : 'محاولات كثيرة. حاول لاحقًا.',
          PasswordOutcome.invalid => 'راجع الحقول.',
          null => null,
        };
        return PopScope(
          canPop: !s.busy,
          child: Directionality(
            textDirection: TextDirection.rtl,
            child: Card(
              color: Colors.white,
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text(
                      'تغيير كلمة المرور',
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontWeight: FontWeight.bold,
                        fontSize: 18,
                      ),
                    ),
                    for (var i = 0; i < 3; i++) ...[
                      Padding(
                        padding: const EdgeInsets.only(top: 12),
                        child: TextField(
                          controller: fields[i],
                          enabled: !cubit.blocked,
                          obscureText: hidden[i],
                          autocorrect: false,
                          enableSuggestions: false,
                          enableIMEPersonalizedLearning: false,
                          keyboardType: TextInputType.visiblePassword,
                          textDirection: TextDirection.ltr,
                          decoration: InputDecoration(
                            labelText: labels[i],
                            errorMaxLines: 4,
                            errorText:
                                s.result?.fields.contains(keys[i]) == true
                                ? errors[i]
                                : null,
                            suffixIcon: IconButton(
                              tooltip: hidden[i]
                                  ? 'إظهار ${labels[i]}'
                                  : 'إخفاء ${labels[i]}',
                              onPressed: () =>
                                  setState(() => hidden[i] = !hidden[i]),
                              icon: Icon(
                                hidden[i]
                                    ? Icons.visibility_outlined
                                    : Icons.visibility_off_outlined,
                              ),
                            ),
                          ),
                        ),
                      ),
                      // نعرض التقدير للكلمة الجديدة وحدها دون فحص الكلمة الحالية أو التأكيد.
                      if (i == 1)
                        PasswordStrengthIndicator(controller: fields[i]),
                    ],
                    const SizedBox(height: 16),
                    if (message != null)
                      Semantics(liveRegion: true, child: Text(message)),
                    FilledButton(
                      onPressed: cubit.blocked
                          ? null
                          : () => cubit.submit(
                              fields[0].text,
                              fields[1].text,
                              fields[2].text,
                            ),
                      child: Text(
                        s.busy ? 'جارٍ التغيير…' : 'تغيير كلمة المرور',
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        );
      },
    ),
  );
}
