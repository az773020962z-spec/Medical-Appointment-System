import 'package:flutter_bloc/flutter_bloc.dart';
import '../domain/patient_profile.dart';
import '../domain/profile_repository.dart';

enum ProfilePhase { loading, ready, saving, saved, failed }

typedef ProfileState = ({
  ProfilePhase phase,
  PatientProfile? profile,
  ProfileFailure? failure,
});

class ProfileCubit extends Cubit<ProfileState> {
  ProfileCubit(this.repository)
    : super((phase: ProfilePhase.ready, profile: null, failure: null));
  final ProfileRepository repository;
  Future<void> load() => _run(null);
  Future<void> save(String input) => _run(input);

  /// نمنع تداخل الطلبات ولا نعرض نجاح التعديل قبل وصول الاسم من الخادم.
  Future<void> _run(String? input) async {
    if (isClosed ||
        state.phase == ProfilePhase.loading ||
        state.phase == ProfilePhase.saving) {
      return;
    }
    final previous = state.profile;
    if (input != null && previous == null) return;
    emit((
      phase: input == null ? ProfilePhase.loading : ProfilePhase.saving,
      profile: previous,
      failure: null,
    ));
    try {
      final result = input == null
          ? await repository.load()
          : await repository.rename(
              previous!,
              ProfileName.parse(input) ?? (throw ProfileFailure.invalidName),
            );
      if (!isClosed) {
        emit((
          phase: input == null ? ProfilePhase.ready : ProfilePhase.saved,
          profile: result,
          failure: null,
        ));
      }
    } on ProfileFailure catch (error) {
      // عند غموض الحفظ نطلب قراءة جديدة قبل السماح بإرسال آخر.
      if (!isClosed) {
        emit((
          phase: ProfilePhase.failed,
          profile: error == ProfileFailure.invalidName ? previous : null,
          failure: error,
        ));
      }
    }
  }
}
