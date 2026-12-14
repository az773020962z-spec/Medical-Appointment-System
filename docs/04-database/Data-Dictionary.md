# قاموس الجداول والحقول

حالة الوثيقة · مسودة توثيقية، 9 ديسمبر 2026.

يعرض القاموس أسماء الجداول ومالك الكتابة ووصف الحقول والقيود من مراجعة 7 ديسمبر 2026. تحمل صفوف المصدر درجة استعادة التفاصيل، ويعرض العمود الأخير مفتاح بحث مقترحًا.

تستخدم الوثيقة الأصلية الرموز `*` للمفتاح الأساسي و`^` للخارجي و`!` للتفرّد و`?` لقبول القيمة الفارغة و`⁺` للقيمة غير السالبة. تضم المراجعة حقولًا مستعادة لـ42 جدولًا ولسجل التدقيق من مراجعة وحدته، واستعادة جزئية لسجل التسليم، وحقولًا مقترحة لـ11 جدولًا.

### الحسابات والصلاحيات وملفات المرضى

| الجدول ومالك الكتابة الوظيفي | الحقول بحسب نوعها | العلاقة أو قيد السلامة | مفتاح بحث مقترح |
| --- | --- | --- | --- |
| users<br>حساب الدخول<br>المصادقة  MOD-01<br>حقول من المصدر | `UUID  id*   /   VARCHAR(150)  full_name, email!?   /   VARCHAR(20)  phone!, account_type   /   VARCHAR(50)  username!?   /   VARCHAR(255)  password, pin_hash?   /   BOOLEAN  is_active   /   DATETIME  last_login_at?` | الهاتف فريد. تُحفظ كلمة السر ورمز الدخول بصيغة مجزأة. استكشاف التطبيق متاح قبل تسجيل الدخول. | phone |
| roles<br>دور المستخدم<br>المصادقة  MOD-01<br>حقول من المصدر | `UUID  id*   /   VARCHAR(50)  name!   /   VARCHAR(255)  description?` | اسم الدور فريد. يمكن للموظف الجمع بين أكثر من دور. | name |
| permissions<br>إذن تنفيذ إجراء<br>المصادقة  MOD-01<br>حقول من المصدر | `UUID  id*   /   VARCHAR(100)  name!   /   VARCHAR(255)  description?` | اسم الصلاحية فريد. يحدد نطاق التفويض أين يُستخدم الإذن. | name |
| user_roles<br>إسناد دور<br>المصادقة  MOD-01<br>حقول من المصدر | `UUID  user_id*^, role_id*^` | يربط الحساب بالدور. يشكل المفتاحان معًا المفتاح الأساسي. امتداد النطاق يحتاج اعتمادًا. | role_id, user_id |
| role_permissions<br>منح صلاحية لدور<br>المصادقة  MOD-01<br>حقول من المصدر | `UUID  role_id*^, permission_id*^` | يربط الدور بالصلاحية. المفتاح المركب يمنع تكرار المنح. | permission_id, role_id |
| patients<br>ملف المستفيد<br>المرضى  MOD-02<br>حقول من المصدر | `UUID  id*   /   VARCHAR(30)  patient_number!   /   VARCHAR(150)  full_name   /   VARCHAR(10)  gender?   /   DATE  birth_date?   /   VARCHAR(20)  phone?   /   VARCHAR(255)  address?   /   BOOLEAN  is_active` | رقم الملف فريد. الهاتف اختياري وقد تشترك فيه أسرة، ويستطيع الاستقبال إنشاء ملف حضوري. | phone |
| patient_accounts<br>تفويض حساب على ملف<br>المرضى  MOD-02<br>حقول من المصدر | `UUID  id*, user_id^, patient_id^   /   VARCHAR(30)  relationship   /   VARCHAR(20)  authorization_status   /   BOOLEAN  is_primary` | زوج الحساب والمريض فريد. تتحقق المواعيد من التفويض الفعّال قبل قبول حجز المستفيد. | patient_id, authorization_status |

### الأطباء والتخصصات والخدمات والأسعار

| الجدول ومالك الكتابة الوظيفي | الحقول بحسب نوعها | العلاقة أو قيد السلامة | مفتاح بحث مقترح |
| --- | --- | --- | --- |
| doctors<br>الملف المهني للطبيب<br>الأطباء والخدمات  MOD-03<br>حقول من المصدر | `UUID  id*, employee_id^!, room_id^!?   /   VARCHAR(100)  title?   /   TEXT  biography?   /   VARCHAR(255)  image_path?   /   BOOLEAN  is_active` | موظف واحد لكل طبيب. الغرفة الثابتة اختيارية وفريدة عند إسنادها. للموظف حساب مستقل عن ملفه المهني. | employee_id |
| specialties<br>دليل التخصصات<br>الأطباء والخدمات  MOD-03<br>حقول من المصدر | `UUID  id*   /   VARCHAR(100)  name!   /   TEXT  description?   /   BOOLEAN  is_active` | اسم التخصص فريد. يحفظ التعطيل ارتباطات الأطباء السابقة. | name |
| doctor_specialties<br>تخصصات الطبيب<br>الأطباء والخدمات  MOD-03<br>حقول من المصدر | `UUID  doctor_id*^, specialty_id*^` | جسر بين الأطباء والتخصصات. المفتاح الأساسي هو الزوج كاملًا. | specialty_id, doctor_id |
| doctor_departments<br>أقسام الطبيب<br>الأطباء والخدمات  MOD-03<br>حقول من المصدر | `UUID  doctor_id*^, department_id*^` | جسر بين الأطباء والأقسام. تتحقق الجدولة من عضوية الطبيب في قسم الوردية. | department_id, doctor_id |
| services<br>دليل الخدمات<br>الأطباء والخدمات  MOD-03<br>حقول من المصدر | `UUID  id*   /   VARCHAR(150)  name   /   TEXT  description?   /   SMALLINT⁺  default_duration   /   BOOLEAN  is_active` | المدة الافتراضية بالدقائق. مقترح أن تكون موجبة عند اعتماد الخدمة. | is_active, name |
| doctor_services<br>خدمة يقدمها طبيب<br>الأطباء والخدمات  MOD-03<br>حقول من المصدر | `UUID  id*, doctor_id^, service_id^   /   SMALLINT⁺  duration_minutes   /   BOOLEAN  is_active` | زوج الطبيب والخدمة فريد. تُستخدم مدة هذا الارتباط في حجز الخدمة. | service_id, is_active |
| service_prices<br>سعر نافذ لخدمة الطبيب<br>الأطباء والخدمات  MOD-03<br>حقول من المصدر | `UUID  id*, doctor_service_id^   /   DECIMAL(12,2)  price   /   DATETIME  effective_from, effective_to?` | يرتبط السعر بخدمة الطبيب. يمنع تداخل فترات نفاذ السعر لنفس الارتباط. يحتفظ الحجز بالسعر المتفق عليه. | doctor_service_id, effective_from |

### الورديات والسعة والتخصيصات

| الجدول ومالك الكتابة الوظيفي | الحقول بحسب نوعها | العلاقة أو قيد السلامة | مفتاح بحث مقترح |
| --- | --- | --- | --- |
| schedule_templates<br>قالب دوام أسبوعي<br>الجدولة  MOD-04<br>حقول من المصدر | `UUID  id*, doctor_id^, department_id^   /   TINYINT⁺  day_of_week   /   TIME  start_time, end_time   /   VARCHAR(20)  scheduling_type   /   SMALLINT⁺  capacity_limit?   /   BOOLEAN  is_active` | يتبع طبيبًا وقسمًا. يوم الأسبوع من ١ إلى ٧. تُولَّد الورديات ضمن أفق متحرك مدته ٣٠ يومًا. | doctor_id, day_of_week |
| shifts<br>وردية بتاريخ محدد<br>الجدولة  MOD-04<br>حقول من المصدر | `UUID  id*, template_id^?, doctor_id^, department_id^, room_id^   /   DATE  shift_date   /   DATETIME  starts_at, ends_at   /   VARCHAR(20)  scheduling_type, administrative_status, operational_status, booking_status` | القالب اختياري. يتطابق الطبيب والقسم والغرفة. يُفحص تداخل الوقت لكل من الطبيب والغرفة. | doctor_id, shift_date<br>room_id, starts_at |
| shift_breaks<br>استراحة داخل الوردية<br>الجدولة  MOD-04<br>حقول من المصدر | `UUID  id*, shift_id^   /   DATETIME  starts_at, ends_at   /   VARCHAR(20)  break_type   /   VARCHAR(255)  reason?` | تقع البداية والنهاية ضمن الوردية. تُستبعد الاستراحة من الوقت القابل للحجز. | shift_id, starts_at |
| schedule_exceptions<br>استثناء من الجدول<br>الجدولة  MOD-04<br>حقول من المصدر | `UUID  id*, doctor_id^?, department_id^?, approved_by^   /   VARCHAR(30)  exception_type   /   DATETIME  starts_at, ends_at   /   VARCHAR(255)  reason` | المعتمِد حساب مستخدم. يُقترح التحقق من نطاق الطبيب أو القسم ومن ترتيب التاريخين. | doctor_id, starts_at |
| daily_capacities<br>سقف الطبيب اليومي<br>السعة  MOD-05<br>حقول من المصدر | `UUID  id*, doctor_id^   /   DATE  capacity_date   /   SMALLINT⁺  maximum_capacity` | زوج الطبيب وتاريخ السعة فريد. يُفحص السقف اليومي عند كل تخصيص بالتوازي مع سعة الحوض. | doctor_id, capacity_date |
| capacity_pools<br>حوض الوردية أو الفترة<br>السعة  MOD-05<br>حقول من المصدر | `UUID  id*, daily_capacity_id^, shift_id^   /   DATETIME  starts_at, ends_at   /   SMALLINT⁺  total_capacity   /   VARCHAR(20)  status   /   BIGINT⁺  version` | يرتبط بالسقف اليومي والوردية. يجب تطابق الطبيب واليوم فيهما. نسخة الحوض لضبط التعديلات المتزامنة. | shift_id, starts_at |
| capacity_allocations<br>تخصيص سعة لحجز<br>السعة  MOD-05<br>حقول من المصدر | `UUID  id*, pool_id^, appointment_id^   /   DATETIME  allocated_start?, allocated_end?, expires_at?, released_at?   /   VARCHAR(30)  allocation_status   /   BIGINT⁺  ownership_version` | يتبع حجزًا وحوضًا. تخصيص فعّال واحد للحجز. تُفحص النافذة وإصدار المالك داخل المعاملة. | pool_id, allocation_status<br>allocation_status, expires_at |

### الحجز والتحصيل والمراجعة المالية

| الجدول ومالك الكتابة الوظيفي | الحقول بحسب نوعها | العلاقة أو قيد السلامة | مفتاح بحث مقترح |
| --- | --- | --- | --- |
| appointments<br>حجز لمستفيد<br>المواعيد  MOD-06<br>حقول من المصدر | `UUID  id*, patient_id^, booked_by^, doctor_service_id^, shift_id^, service_price_id^, policy_version_id^   /   VARCHAR(30)  booking_code!, appointment_status   /   VARCHAR(20)  booking_channel   /   DATE  appointment_date   /   DATETIME  scheduled_at?, confirmed_at?   /   DECIMAL(12,2)  agreed_price   /   VARCHAR(255)  qr_token_hash!?   /   BIGINT⁺  version` | المنفذ حساب مستخدم. تتسق الوردية والخدمة والسعر. يربط الحجز بنسخة السياسة ويحفظ السعر وقت الاتفاق. | patient_id, appointment_date<br>shift_id, appointment_status |
| appointment_changes<br>سجل تعديل الحجز<br>المواعيد  MOD-06<br>حقول من المصدر | `UUID  id*, appointment_id^, old_allocation_id^?, new_allocation_id^?, changed_by^   /   VARCHAR(30)  change_type   /   DECIMAL(12,2)  old_price?, new_price?   /   VARCHAR(255)  reason   /   DATETIME  changed_at` | يرجع التخصيصان القديم والجديد إلى تخصيصات السعة. يحفظ السجل السعر السابق والجديد والسبب والمنفذ. | appointment_id, changed_at |
| financial_obligations<br>مبلغ مستحق على الحجز<br>المالية  MOD-07<br>حقول من المصدر | `UUID  id*, appointment_id^   /   VARCHAR(30)  obligation_type   /   DECIMAL(12,2)  amount   /   VARCHAR(20)  status` | يرتبط كل التزام بالحجز. يُقاس المتبقي بالدفعات والأرصدة المعتمدة المخصصة لذلك الالتزام. | appointment_id, status |
| payments<br>تحصيل أو تحويل<br>المالية  MOD-07<br>حقول من المصدر | `UUID  id*, obligation_id^?, patient_id^, payment_method_id^, collection_account_id^?, cash_session_id^?, verified_by^?   /   DECIMAL(12,2)  amount   /   VARCHAR(100)  reference_number?   /   VARCHAR(20)  transaction_status   /   DATETIME  received_at?, verified_at?` | يمكن تسجيل دفعة دون التزام. وسيلة الدفع وحساب التحصيل والجلسة النقدية مراجع مستقلة. مقترح تمييز المزود لمنع ازدواج التحويل. | obligation_id, transaction_status |
| payment_receipts<br>محاولة إثبات الدفع<br>المالية  MOD-07<br>حقول من المصدر | `UUID  id*, payment_id^, reviewed_by^?   /   VARCHAR(255)  image_path, rejection_reason?   /   TINYINT⁺  attempt_number   /   DATETIME  uploaded_at, reviewed_at?, correction_expires_at?   /   VARCHAR(20)  receipt_status` | الدفعة قد تحمل عدة محاولات. يحفظ الإيصال قرار المراجع وسبب الرفض. مقترح تفرد رقم المحاولة للدفعة. | payment_id, attempt_number |
| financial_review_schedules<br>دوام مراجع الإيصالات<br>الجدولة  MOD-04<br>حقول من المصدر | `UUID  id*, reviewer_id^   /   DATETIME  starts_at, ends_at   /   VARCHAR(20)  review_type, status` | المراجع موظف. تحتسب المالية مهلة المراجعة من فترات العمل المناسبة. تُسجَّل طريقة المراجعة. | reviewer_id, starts_at |

### الاسترداد والأرصدة والصندوق والحضور

| الجدول ومالك الكتابة الوظيفي | الحقول بحسب نوعها | العلاقة أو قيد السلامة | مفتاح بحث مقترح |
| --- | --- | --- | --- |
| refunds<br>رد جزء من دفعة أو كلها<br>المالية  MOD-07<br>حقول من المصدر | `UUID  id*, payment_id^, cash_session_id^?, approved_by^?   /   DECIMAL(12,2)  amount   /   VARCHAR(255)  reason   /   VARCHAR(20)  refund_status   /   VARCHAR(100)  reference_number?   /   DATETIME  refunded_at?` | تُقفل الدفعة عند فحص المبلغ القابل للرد. تُحتسب الاستردادات السابقة والرصيد المشتق من الدفعة قبل الترحيل. | payment_id, refund_status |
| patient_credits<br>رصيد للمريض<br>المالية  MOD-07<br>حقول من المصدر | `UUID  id*, patient_id^, source_payment_id^   /   DECIMAL(12,2)  amount, remaining_amount   /   VARCHAR(20)  status   /   VARCHAR(255)  reason` | يتبع مريضًا ودفعة مصدر. المتبقي بين الصفر وأصل الرصيد. يطابق مجموع الاستخدامات المسجلة. | patient_id, status |
| credit_allocations<br>استخدام رصيد<br>المالية  MOD-07<br>حقول من المصدر | `UUID  id*, credit_id^, obligation_id^?, refund_id^?   /   DECIMAL(12,2)  amount` | يرتبط بالرصيد. مقترح إلزام كل استخدام بوجهة واحدة من الالتزام أو الاسترداد، ومنع تجاوز المتبقي. | credit_id<br>obligation_id |
| cash_drawers<br>صندوق نقدي<br>المالية  MOD-07<br>حقول من المصدر | `UUID  id*   /   VARCHAR(100)  name   /   VARCHAR(20)  drawer_code!   /   BOOLEAN  is_active` | رمز الصندوق فريد. يُحسب الرصيد من جلسات الصندوق وحركاته. | drawer_code |
| cash_sessions<br>وردية صندوق<br>المالية  MOD-07<br>حقول من المصدر | `UUID  id*, drawer_id^, employee_id^, closed_by^?, settled_by^?   /   DECIMAL(12,2)  opening_balance, counted_balance?   /   DATETIME  opened_at, closed_at?   /   VARCHAR(25)  status` | يتبع السجل صندوقًا وموظفًا. جلسة مفتوحة واحدة للصندوق. يقارن الرصيد المعدود بالمحسوب عند الإغلاق. | drawer_id, status |
| financial_entries<br>قيد مالي مرحَّل<br>المالية  MOD-07<br>حقول من المصدر | `UUID  id*, payment_id^?, refund_id^?, credit_allocation_id^?, cash_session_id^?, recorded_by^   /   VARCHAR(30)  entry_type   /   DECIMAL(12,2)  amount   /   VARCHAR(10)  direction   /   VARCHAR(255)  description?   /   DATETIME  recorded_at` | يرتبط بمصدر مالي وبالجلسة عند الدفع النقدي. القيد المعتمد ثابت، ويُسجل التصحيح بقيد مقابل مرتبط بالأصل. | cash_session_id, recorded_at |
| attendance_records<br>حضور وجاهزية المستفيد<br>الحضور  MOD-08<br>حقول من المصدر | `UUID  id*, appointment_id^!, checked_in_by^?, no_show_approved_by^?   /   DATETIME  checked_in_at?   /   VARCHAR(20)  check_in_method?, readiness_status, punctuality_status?   /   VARCHAR(25)  attendance_status` | معرّف الحجز فريد. تتغير الجاهزية والالتزام الزمني بصورة مستقلة. يصدر اعتماد عدم الحضور من مستخدم مخوّل. | appointment_id |

### الطوابير والزيارات والإشعارات

| الجدول ومالك الكتابة الوظيفي | الحقول بحسب نوعها | العلاقة أو قيد السلامة | مفتاح بحث مقترح |
| --- | --- | --- | --- |
| queues<br>طابور الوردية<br>الطوابير  MOD-09<br>حقول من المصدر | `UUID  id*, shift_id^!   /   VARCHAR(20)  queue_status` | معرّف الوردية فريد. لكل وردية طابور رئيسي واحد كحد أقصى. | shift_id |
| queue_entries<br>إدراج مستفيد في الطابور<br>الطوابير  MOD-09<br>حقول من المصدر | `UUID  id*, queue_id^, attendance_id^   /   VARCHAR(20)  ticket_number, entry_type, queue_status   /   TINYINT⁺  priority, requeue_count   /   DATETIME  joined_at, called_at?   /   VARCHAR(255)  priority_reason?` | يرتبط بالحضور والطابور. يحفظ أولوية الإدراج وسببها. يُمنع إدراجان نشطان متعارضان للحضور نفسه. | queue_id, queue_status, priority, joined_at |
| call_attempts<br>محاولة استدعاء<br>الطوابير  MOD-09<br>حقول من المصدر | `UUID  id*, queue_entry_id^, called_by^   /   TINYINT⁺  attempt_number   /   DATETIME  called_at   /   VARCHAR(20)  response_status` | ترجع المحاولة إلى إدراج واحد ومنفذ واحد. مقترح تفرد تسلسل المحاولة داخل الإدراج. | queue_entry_id, attempt_number |
| visits<br>الزيارة التشغيلية<br>الزيارات  MOD-10<br>حقول من المصدر | `UUID  id*, appointment_id^!, parent_visit_id^?   /   VARCHAR(25)  visit_status   /   DATETIME  started_at?, completed_at?   /   TEXT  operational_notes?` | معرّف الحجز فريد. ترتبط زيارة المتابعة اختياريًا بالزيارة الأصلية. التعليق والاستئناف في سجل الأحداث. | appointment_id<br>parent_visit_id |
| visit_events<br>حدث في الزيارة<br>الزيارات  MOD-10<br>حقول من المصدر | `UUID  id*, visit_id^, performed_by^   /   VARCHAR(25)  event_type   /   VARCHAR(255)  reason?   /   DATETIME  occurred_at` | يتبع كل حدث زيارة ومستخدمًا منفذًا. يُحفظ توقيت التنفيذ لتجميع مدد العمل والتوقف. | visit_id, occurred_at |
| notifications<br>إشعار للمستخدم<br>الإشعارات  MOD-11<br>حقول من المصدر | `UUID  id*, user_id^, appointment_id^?   /   VARCHAR(40)  notification_type   /   VARCHAR(150)  title   /   TEXT  message   /   TINYINT⁺  priority   /   VARCHAR(20)  delivery_status   /   DATETIME  scheduled_at?, expires_at?, sent_at?, read_at?   /   SMALLINT⁺  retry_count` | المستلم حساب مستخدم، والحجز اختياري. تُفحص الصلاحية قبل الإرسال. وقت القراءة مستقل عن وقت الإرسال. | delivery_status, scheduled_at |
| device_tokens<br>وسيلة وصول لجهاز<br>الإشعارات  MOD-11<br>حقول من المصدر | `UUID  id*, user_id^   /   VARCHAR(512)  token!   /   VARCHAR(20)  platform   /   BOOLEAN  is_active` | يرتبط الرمز بحساب، وهو فريد بين الأجهزة المسجلة. يُعطَّل الرمز المنتهي عند فشل التسليم الدائم. | user_id, is_active |

### ملكية السعة والمزامنة والسياسات والتدقيق

| الجدول ومالك الكتابة الوظيفي | الحقول بحسب نوعها | العلاقة أو قيد السلامة | مفتاح بحث مقترح |
| --- | --- | --- | --- |
| capacity_ownership<br>مالك حوض السعة<br>المزامنة  MOD-13<br>حقول من المصدر | `UUID  id*, pool_id^!   /   VARCHAR(10)  owner_server   /   BIGINT⁺  ownership_version   /   VARCHAR(25)  ownership_status   /   DATETIME  transferred_at?` | يعرّف المصدر مالكًا واحدًا للحوض. مقترح توحيد التسليم على مستوى يوم الطبيب وحماية جميع أحواضه بالإصدار نفسه. | pool_id |
| ownership_transfers<br>عملية تسليم الملكية<br>المزامنة  MOD-13<br>مسترجع جزئيًا | `UUID  id*, daily_capacity_id^~   /   VARCHAR(10)  source_server, target_server~   /   BIGINT⁺  from_version~, to_version~, checkpoint_seq?~   /   VARCHAR(25)  transfer_status~   /   DATETIME  prepared_at~, committed_at?~` | يختلف المصدر عن الوجهة. مقترح تسليم واحد مفتوح للسقف اليومي وربط الإقرار بنقطة التحقق وإصدار التسليم. | daily_capacity_id, transfer_status |
| sync_events<br>حدث مزامنة دائم<br>المزامنة  MOD-13<br>حقول مقترحة | `UUID  id*, entity_id   /   VARCHAR(10)  source_server   /   BIGINT⁺  source_seq, entity_version   /   VARCHAR(50)  entity_type   /   VARCHAR(60)  event_type   /   JSON  payload   /   VARCHAR(20)  sync_status   /   DATETIME  occurred_at, retry_at?` | معرّف الحدث مفتاح لمنع التكرار. مقترح تفرد تسلسل المصدر وإرفاق إصدار الكيان. تُحفظ نتيجة التطبيق لدى المستلم. | source_server, source_seq<br>sync_status, retry_at |
| sync_conflicts<br>حالة تعارض للمراجعة<br>المزامنة  MOD-13<br>حقول مقترحة | `UUID  id*, event_id^, resolved_by^?   /   VARCHAR(150)  reason   /   VARCHAR(20)  resolution_status   /   DATETIME  resolved_at?` | يرتبط التعارض بالحدث. يتطلب الإغلاق قرارًا موثقًا ومنفذًا ووقتًا. الكيان المختلف يُستدل عليه من الحدث. | resolution_status, event_id |
| policies<br>تعريف سياسة<br>الإعدادات  MOD-14<br>حقول مقترحة | `UUID  id*   /   VARCHAR(80)  policy_key!   /   VARCHAR(150)  name   /   BOOLEAN  is_active` | مفتاح السياسة ثابت وفريد. القيم الفعلية في الإصدارات التابعة لها. | policy_key |
| policy_versions<br>إصدار سياسة ضمن نطاق<br>الإعدادات  MOD-14<br>حقول مقترحة | `UUID  id*, policy_id^   /   VARCHAR(100)  scope_key   /   BIGINT⁺  version   /   JSON  value   /   DATETIME  effective_from, effective_to?   /   VARCHAR(20)  status` | مقترح تفرد السياسة والنطاق والإصدار. يمنع تداخل فترات الإصدار النافذ للنطاق نفسه، ويُحفظ الإصدار المرتبط بحجز. | policy_id, scope_key, effective_from |
| audit_logs<br>أثر العملية الحساسة<br>التدقيق  MOD-15<br>حقول من المصدر | `UUID  id*, user_id^?, entity_id   /   VARCHAR(100)  action   /   VARCHAR(50)  entity_type   /   JSON  old_values?, new_values?   /   VARCHAR(10)  source_server   /   VARCHAR(45)  ip_address?   /   DATETIME  occurred_at` | المستخدم اختياري للعمل الآلي. نوع الكيان ومعرّفه مرجع منطقي متعدد الأنواع. تُحجب الأسرار من القيم المسجلة. | entity_type, entity_id<br>user_id, occurred_at<br>occurred_at |

### البيانات الأساسية والمرجعية

| الجدول ومالك الكتابة الوظيفي | الحقول بحسب نوعها | العلاقة أو قيد السلامة | مفتاح بحث مقترح |
| --- | --- | --- | --- |
| medical_centers<br>تعريف المركز<br>البيانات الأساسية  MOD-16<br>حقول مقترحة | `UUID  id*   /   VARCHAR(30)  code!   /   VARCHAR(150)  name   /   VARCHAR(64)  timezone   /   BOOLEAN  is_active` | سجل للمركز العامل. يُستخدم توقيت المركز لاشتقاق يوم العمل المحلي من وقت الحدث المرجعي. | code |
| departments<br>أقسام المركز<br>البيانات الأساسية  MOD-16<br>حقول مقترحة | `UUID  id*, center_id^   /   VARCHAR(30)  code   /   VARCHAR(150)  name   /   BOOLEAN  is_active` | يتبع القسم مركزًا. مقترح تفرد رمز القسم داخل المركز. | center_id, code |
| rooms<br>غرف القسم<br>البيانات الأساسية  MOD-16<br>حقول مقترحة | `UUID  id*, department_id^   /   VARCHAR(30)  code   /   BOOLEAN  is_active` | تتبع الغرفة قسمًا. مقترح تفرد رمز الغرفة ضمن القسم. قيد غرفة الطبيب مثبت في جدول الأطباء. | department_id, code |
| employees<br>هوية الموظف الوظيفية<br>البيانات الأساسية  MOD-16<br>حقول مقترحة | `UUID  id*, center_id^, user_id^!?   /   VARCHAR(30)  employee_number!   /   VARCHAR(150)  full_name   /   BOOLEAN  is_active` | يرتبط الموظف بالمركز. ربطه بحساب مستخدم اختياري وفريد في المقترح، ويشير الطبيب إلى موظفه. | employee_number<br>user_id |
| payment_methods<br>وسائل الدفع<br>البيانات الأساسية  MOD-16<br>حقول مقترحة | `UUID  id*   /   VARCHAR(30)  code!   /   VARCHAR(100)  name   /   BOOLEAN  is_active` | رمز ثابت لكل طريقة مثل النقد والمحفظة. تتبع الدفعات الوسيلة المستخدمة وقت التحصيل. | code |
| collection_accounts<br>وجهات التحصيل<br>البيانات الأساسية  MOD-16<br>حقول مقترحة | `UUID  id*, payment_method_id^   /   VARCHAR(40)  provider_code   /   VARCHAR(100)  account_ref   /   BOOLEAN  is_active` | ترتبط الوجهة بوسيلة الدفع والمزود. مقترح تفرد مرجع الحساب داخل المزود، مع الحفاظ على السجل التاريخي. | provider_code, account_ref |
| reference_values<br>قيم القوائم المرجعية<br>البيانات الأساسية  MOD-16<br>حقول مقترحة | `UUID  id*   /   VARCHAR(50)  group_code, value_code   /   VARCHAR(150)  label   /   BOOLEAN  is_active` | رمز القيمة فريد داخل مجموعته. يسمح التعطيل بقراءة الحركات القديمة مع وقف الاختيار الجديد. | group_code, value_code |

## المراجع

[تصميم قاعدة البيانات وقاموسها](../الملفات%20الكامله/تصميم%20قاعدة%20بيانات%20نظام%20حجز%20المواعيد%20الطبية.docx) · [التصميم المعماري ومسارات العمل](../الملفات%20الكامله/02-design.docx)

[تصميم قاعدتي البيانات](Database-Design.md) · [قيود البيانات وسياساتها](Database-Policies.md) · [فهرس الوثائق](../README.md)

## تخصيص أرقام السجلات — 13 ديسمبر 2026

يضيف الترحيل 2026_12_13_000001 قيمة UUID افتراضية لمفاتيح id الطبية في 51 جدولًا على كل خادم. يمكن للخادم إرسال UUID قائم عند إعادة تسليم حدث أو إسناد سجل معروف. تحافظ جداول الربط على مفاتيح الوالدين. رقم الموظف يولّد بالترحيل السابق. رقم المريض ورمز الحجز ورمز الصندوق قيم تلقائية فريدة بقيودها، وعند الحجز تبقى أسرار QR والتحقق منفصلة عن رمز العرض.

تولّد القاعدة رقم الغرفة ضمن المركز، وتذكرة الانتظار ضمن الطابور، ومحاولة النداء ضمن القيد، ومحاولة الإيصال ضمن الدفع، وإصدار السياسة ضمن السياسة والنطاق. يعمل عداد InnoDB في معاملة الإدراج ويحترم الأرقام السابقة ضمن نطاقه. يخصّص خادم العملية الرقم مرة واحدة. عند المزامنة يُنقل الرقم المخصّص مع المعرّف. تبقى أرقام الهاتف والتحويل والحساب المالي من مصدرها، وتُختار العلاقات في الواجهة بالبحث أو القائمة. يحتفظ حساب نشر الترحيلات بملكية المشغلات وصلاحياتها على الخادم.
