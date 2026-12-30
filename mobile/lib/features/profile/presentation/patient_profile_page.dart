import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import '../domain/profile_repository.dart';
import 'profile_cubit.dart';

class PatientProfilePage extends StatelessWidget {
  const PatientProfilePage({
    super.key,
    required this.repository,
    required this.onLogout,
    required this.onSessionFailure,
    this.passwordSection,
  });
  final ProfileRepository repository;
  final VoidCallback onLogout;
  final ValueChanged<ProfileFailure> onSessionFailure;
  final Widget Function(ValueChanged<bool> onBusy)? passwordSection;
  @override
  Widget build(BuildContext context) => BlocProvider(
    create: (_) => ProfileCubit(repository)..load(),
    child: Directionality(
      textDirection: TextDirection.rtl,
      child: Theme(
        data: ThemeData(
          fontFamily: 'Cairo',
          colorScheme: ColorScheme.fromSeed(
            seedColor: const Color(0xff0d9488),
            primary: const Color(0xff006a61),
          ),
          scaffoldBackgroundColor: const Color(0xfff8fafc),
        ),
        child: _Account(page: this),
      ),
    ),
  );
}

class _Account extends StatefulWidget {
  const _Account({required this.page});
  final PatientProfilePage page;
  @override
  State<_Account> createState() => _AccountState();
}

class _AccountState extends State<_Account> {
  bool editing = false;
  bool passwordBusy = false;
  final name = TextEditingController();
  @override
  void dispose() {
    name.dispose();
    super.dispose();
  }

  @override
  Widget build(
    BuildContext context,
  ) => BlocConsumer<ProfileCubit, ProfileState>(
    listener: (_, s) {
      if (s.phase == ProfilePhase.ready || s.phase == ProfilePhase.saved) {
        name.text = s.profile!.fullName;
      }
      if (s.failure
          case ProfileFailure.expired ||
              ProfileFailure.changedSession ||
              ProfileFailure.cleanupFailed) {
        name.clear();
        widget.page.onSessionFailure(s.failure!);
      }
    },
    builder: (context, s) {
      final cubit = context.read<ProfileCubit>();
      final profile = s.profile;
      // يبقى النموذجان في الشجرة أثناء التمرير، ونسمح بطلب تعديل واحد في كل مرة.
      final saving = s.phase == ProfilePhase.saving || passwordBusy;
      return PopScope(
        canPop: !saving,
        child: Scaffold(
          appBar: AppBar(title: const Text('حسابي'), centerTitle: true),
          body: SafeArea(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (s.phase == ProfilePhase.loading)
                    const Center(child: CircularProgressIndicator())
                  else if (profile == null) ...[
                    Text(
                      s.failure == ProfileFailure.unavailable
                          ? 'تعذّر تأكيد بيانات الحساب. أعد تحميلها قبل التعديل.'
                          : 'تعذّر متابعة الجلسة.',
                    ),
                    if (s.failure == ProfileFailure.unavailable)
                      OutlinedButton(
                        onPressed: cubit.load,
                        child: const Text('إعادة تحميل البيانات'),
                      ),
                  ] else ...[
                    SegmentedButton<bool>(
                      segments: const [
                        ButtonSegment(value: false, label: Text('نظرة عامة')),
                        ButtonSegment(
                          value: true,
                          label: Text('تعديل الملف الشخصي'),
                        ),
                      ],
                      showSelectedIcon: false,
                      selected: {editing},
                      onSelectionChanged: saving
                          ? null
                          : (v) => setState(() {
                              editing = v.single;
                              name.text = profile.fullName;
                            }),
                    ),
                    const SizedBox(height: 20),
                    if (!editing)
                      Card(
                        color: Colors.white,
                        child: ListTile(
                          contentPadding: const EdgeInsets.all(16),
                          leading: CircleAvatar(
                            backgroundColor: const Color(0xffccfbf1),
                            child: Text(
                              profile.fullName.trim().characters.first,
                            ),
                          ),
                          title: Text(profile.fullName),
                          subtitle: Text(
                            profile.phone ?? 'الهاتف غير متاح',
                            textDirection: profile.phone == null
                                ? null
                                : TextDirection.ltr,
                          ),
                          trailing: TextButton(
                            onPressed: () => setState(() => editing = true),
                            child: const Text('تعديل'),
                          ),
                        ),
                      )
                    else ...[
                      Card(
                        color: Colors.white,
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              TextField(
                                controller: name,
                                enabled: !saving,
                                onChanged: (_) => setState(() {}),
                                decoration: InputDecoration(
                                  labelText: 'الاسم الكامل',
                                  prefixIcon: const Icon(Icons.person_outline),
                                  errorText:
                                      s.failure == ProfileFailure.invalidName
                                      ? 'أدخل اسمًا من 1 إلى 150 محرفًا.'
                                      : null,
                                ),
                              ),
                              const SizedBox(height: 16),
                              TextFormField(
                                initialValue: profile.phone ?? 'غير متاح',
                                readOnly: true,
                                textDirection: profile.phone == null
                                    ? null
                                    : TextDirection.ltr,
                                decoration: const InputDecoration(
                                  labelText: 'رقم الهاتف',
                                  helperText:
                                      'لا يمكن تغيير رقم الهاتف من هنا.',
                                  prefixIcon: Icon(Icons.lock_outline),
                                ),
                              ),
                              const SizedBox(height: 16),
                              if (s.phase == ProfilePhase.saved &&
                                  name.text == profile.fullName)
                                const Text('تم حفظ التغييرات بنجاح'),
                              FilledButton(
                                onPressed: saving
                                    ? null
                                    : () => cubit.save(name.text),
                                child: Text(
                                  s.phase == ProfilePhase.saving
                                      ? 'جارٍ الحفظ…'
                                      : 'حفظ التغييرات',
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      if (widget.page.passwordSection != null)
                        AbsorbPointer(
                          absorbing: saving,
                          child: widget.page.passwordSection!(
                            (busy) => setState(() => passwordBusy = busy),
                          ),
                        ),
                    ],
                    TextButton.icon(
                      onPressed: saving ? null : widget.page.onLogout,
                      icon: const Icon(Icons.logout),
                      label: const Text('تسجيل الخروج'),
                    ),
                  ],
                ],
              ),
            ),
          ),
        ),
      );
    },
  );
}
