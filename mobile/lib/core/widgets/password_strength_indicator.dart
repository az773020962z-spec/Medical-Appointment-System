import 'package:flutter/material.dart';
import '../security/password_strength.dart';

class PasswordStrengthIndicator extends StatelessWidget {
  const PasswordStrengthIndicator({super.key, required this.controller});
  final TextEditingController controller;

  /// نحدّث المؤشر وحده عند تغيّر الحقل، دون إضافة المدخل إلى حالة التطبيق.
  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: controller,
    builder: (context, _) {
      final result = assessStrength(controller.text);
      final (label, color) = switch (result.level) {
        Strength.empty => (
          result.limit == null ? 'لم تُدخل كلمة مرور' : 'تجاوز الحد',
          const Color(0xff475569),
        ),
        Strength.weak => ('ضعيفة', const Color(0xffb42332)),
        Strength.fair => ('متوسطة', const Color(0xffa74606)),
        Strength.strong => ('قوية', const Color(0xff14753f)),
        Strength.veryStrong => ('قوية جدًا', const Color(0xff005541)),
      };
      final level = result.level.index;
      final heading = 'قوة كلمة المرور · $label';

      final over = level == 0 && result.limit != null;
      final duration = MediaQuery.disableAnimationsOf(context)
          ? Duration.zero
          : const Duration(milliseconds: 200);
      final rule = over
          ? result.limit!
          : result.limit == null
          ? '15 محرفًا على الأقل · 72 بايتًا كحد أقصى'
          : '${controller.text.runes.length} من 15 محرفًا · حتى 72 بايتًا';
      return Directionality(
        textDirection: TextDirection.rtl,
        child: Padding(
          padding: const EdgeInsets.only(top: 10, bottom: 2),
          child: DefaultTextStyle(
            style: const TextStyle(
              fontFamily: 'Cairo',
              fontSize: 12,
              height: 1.55,
              color: Color(0xff475569),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // يعلن القارئ الدرجة مرة واحدة دون قراءة كل مقطع أو كل ضغطة.
                Semantics(
                  liveRegion: true,
                  label: heading,
                  value: level == 0 ? null : '$level من 4',
                  excludeSemantics: true,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Wrap(
                        alignment: WrapAlignment.spaceBetween,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        spacing: 8,
                        runSpacing: 4,
                        children: [
                          const Text(
                            'قوة كلمة المرور',
                            style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w700,
                              color: Color(0xff0f172a),
                            ),
                          ),
                          AnimatedContainer(
                            duration: duration,
                            curve: Curves.easeOutCubic,
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 2,
                            ),
                            decoration: BoxDecoration(
                              color: color.withValues(alpha: 0.08),
                              borderRadius: BorderRadius.circular(16),
                            ),
                            child: Text(
                              label,
                              style: TextStyle(
                                color: color,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      _segments(level, color, duration),
                    ],
                  ),
                ),
                const SizedBox(height: 8),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Icon(
                        over ? Icons.info_outline : Icons.straighten_rounded,
                        size: 16,
                        color: over
                            ? const Color(0xffb42332)
                            : const Color(0xff526579),
                      ),
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        rule,
                        semanticsLabel: 'حدود كلمة المرور. $rule',
                        style: TextStyle(
                          color: over
                              ? const Color(0xffb42332)
                              : const Color(0xff475569),
                        ),
                      ),
                    ),
                  ],
                ),
                if (result.tip.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(
                      'نصيحة: ${result.tip}',
                      style: const TextStyle(
                        color: Color(0xff006a61),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
      );
    },
  );

  /// تتقاسم المقاطع العرض المتاح من اليمين، وتُلغى الحركة عند طلب تقليلها.
  Widget _segments(int level, Color color, Duration duration) => Row(
    children: [
      for (var i = 0; i < 4; i++) ...[
        if (i > 0) const SizedBox(width: 6),
        Expanded(
          child: AnimatedContainer(
            duration: duration,
            curve: Curves.easeOutCubic,
            height: 6,
            decoration: BoxDecoration(
              color: i < level ? color : const Color(0xffdce5eb),
              borderRadius: BorderRadius.circular(6),
            ),
          ),
        ),
      ],
    ],
  );
}
