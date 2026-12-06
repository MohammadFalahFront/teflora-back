# سكيما قاعدة بيانات Teflora

نظام مركز تأهيل وتربية خاصة: بوابة أهالٍ، لوحة إدارة، وصفحات للزوار.
هذا الملف **تصميم مرجعي** للنظام كاملًا (75 جدولًا). الـ migrations تُكتب لكل وحدة فقط عند بنائها، وتُراجع على هذا التصميم وقتها.
الجداول المبنية حاليًا: `users`، `roles` و`permissions` وجداول ربطها، `personal_access_tokens`، `specializations`، وحدات الأقسام والمناصب والدوامات والموظفين، وملفات أولياء الأمور والأطفال وطلبات الحجز، والجدولة والحجوزات، وبنك أدوات التقييم ومسار الاستشارات والتقييمات والتوصيات والتقارير والخطط الفردية وأهدافها، وجداول Laravel الأساسية (cache، jobs، sessions).

**النطاق:** النظام ينتهي عند التقييم والتقرير والخطة الفردية. الجلسات العلاجية والمتابعة وإعادة التقييم الدوري خارج النطاق، ولا توجد لها جداول.

**محتوى أدوات التقييم:** البنية تدعم إدخال الأدوات والفئات والمجالات والبنود وسلالم الدرجات، لكن لا تُزرع بنود أو صياغات جاهزة؛ يضيف المركز المحتوى الذي يملك ترخيص استخدامه. تدفق الاعتماد السريري الحالي يستخدم حالات السجل وصلاحيات الإرسال والاعتماد والنشر؛ محرك مسارات الموافقة القابل للتهيئة في القسم 8 وحدة مستقلة.

بُني التصميم على المتطلبات المكتوبة، ثم رُوجع على هيكل لوحة إدارة نظام سوا (الحقول وتسلسل العمل فقط، دون أي بيانات أطفال).

## مسار العمل الأساسي

```
زائر / ولي أمر
   │  نموذج «احجز تقييم» (booking_requests) أو حجز من البوابة
   ▼
حجز استشارة (bookings, type=consultation) ── في فترة متاحة (availability_slots)
   │  الاستقبال يقبل الطلب (acceptance)
   ▼
الاستشارة (consultations) ── المستشار يكتب الحالة والملاحظات
   ├──► التوصيات (recommendations)
   └──► التقييمات المطلوبة (required_assessments)
            │  توزيع التقييمات على أخصائي مؤهل (assessment_tool_employee)
            ▼
        حجز تقييم ← إجراء التقييم (assessments + assessment_results)
            │  مسار الموافقة "evaluation" (approval_requests)
            ▼
        إرسال النتيجة للأهل (sent_to_parent_at) ← التقرير (reports) ← الخطة الفردية (iep_plans)
```

## قواعد عامة

| القاعدة | التطبيق |
|---|---|
| تعدد اللغات | الحقول التي يراها المستخدم من نوع `json` بصيغة `{"ar": "...", "en": "..."}`، وتُقرأ بحزمة `spatie/laravel-translatable`. |
| الحالات والأنواع | أعمدة `string` تُضبط قيمها بـ PHP Enums في `app/Enums`. القيم المسموحة مكتوبة كتعليق بجانب كل عمود. |
| الحذف | `softDeletes` على كل السجلات المهمة. |
| الملفات | جدول واحد `attachments` متعدد الأشكال لكل المرفقات. |
| الموافقات | محرك مسارات قابل للإعداد (القسم 8)، يعمل مع أي سجل. |
| السجل الرقابي | `activity_logs`: من فعل ماذا ومتى، مع القيم قبل التعديل وبعده. |
| الصلاحيات | جداول بنفس شكل `spatie/laravel-permission`. ثبّت الحزمة ولا تنشر الـ migration الخاص بها. |
| التوكنات | `personal_access_tokens` بنفس شكل Sanctum. |

---

## 1. المستخدمون والصلاحيات

- **users**: كل من يسجّل دخوله. يحدد الحقل `type` النوع (`admin | employee | parent`)، والتفاصيل في `employees` أو `guardians`.
- **roles / permissions** وجداول الربط الثلاثة.
  - أدوار مقترحة (مأخوذة من سوا): `general_manager, programs_manager, technical_supervisor, department_head, deputy_head, consultant, therapist, reception, hr_manager, hr_officer, finance_manager, admin, parent`.
  - تسمية الصلاحيات: `module.action`، مثل `children.view`, `bookings.accept`, `assessments.conduct`, `assessments.approve`, `reports.publish`, `leave.approve`.

## 2. الموارد البشرية والهيكل التنظيمي

| الجدول | الوصف |
|---|---|
| departments | الأقسام: النوع (`clinical/administrative/support`)، الرئيس، والنائب. منهما تُحدَّد الموافقات من نوع `department_head` و`department_deputy`. |
| positions | شجرة المناصب (الهيكل التنظيمي) عبر `parent_id` و`org_level`. |
| shifts | الدوامات، ومعها مدة السماح بالتأخير. أوقاتها في `working_hours`. |
| specializations | التخصصات، مع لون لكل تخصص في التقويم. |
| employees | ملف الموظف: القسم، المنصب، الدوام، المدير المباشر، رخصة المزاولة، العقد، رصيد الإجازات. للمعالج: `is_therapist`، `work_types` (استشارات، تقييمات)، و`serves_age_from/to_months` (أعمار الأطفال الذين يعمل معهم). |
| employee_specialization / department_employee | الموظف قد يحمل أكثر من تخصص، أو يعمل في أكثر من قسم. |
| leave_types / leave_requests | الإجازات والمغادرات بالساعة في جدول واحد (`kind`). |
| attendance_records | الحضور والانصراف. |

## 3. أوقات العمل والجدولة

| الجدول | الوصف |
|---|---|
| working_hours | `shift_id` لأوقات دوام، `employee_id` لاستثناء خاص بموظف، وكلاهما NULL لأوقات دوام المركز. |
| availability_slots | **أوقات العمل** في لوحة الإدارة: فترات يفتحها كل أخصائي للحجز، مع نوع ما يُحجز فيها (`allowed_types`، مثل استشارة أو تقييم Milestones). الحجز يُربط بالفترة. |
| holidays | العطل الرسمية. |
| rooms | الغرف والقاعات. |
| programs / services | البرامج (تُعرض في موقع الزوار) والخدمات القابلة للحجز. |

**جدولي**: يُبنى بالاستعلام ولا يحتاج جدولًا. يجمع للموظف المسجّل دخوله: دوامه (`shift` → `working_hours`)، حجوزاته (استشارات وتقييمات)، اجتماعاته، إجازاته، والعطل. ومنها تُحسب مؤشرات اليوم كما في سوا: الدقائق المشغولة، التعارضات، العمل خارج الدوام، والأيام المزدحمة.

## 4. بوابة الأهل والأطفال

| الجدول | الوصف |
|---|---|
| guardians | ولي الأمر (حساب في `users`). |
| children | ملف الطفل: البيانات الأساسية، مكان الولادة، التشخيص، الملف الطبي والسلوكي، والحالة. الجنس مهم لأنه يحدد صيغة نصوص التقارير (مذكر أو مؤنث). |
| child_guardian / child_emergency_contacts | أولياء الأمر وجهات الطوارئ. |
| child_program_enrollments | التسجيل في البرامج. |
| child_staff_assignments | من يعمل مع الطفل. صفحة **أطفال المستشار** = الأطفال المرتبطون بالمستشار عبر `role = consultant`، مع استشاراتهم ومواعيدهم وتقييماتهم وآخر نشاط. |

## 5. الحجوزات

| الجدول | الوصف |
|---|---|
| booking_requests | نموذج «احجز تقييم الآن» للزوار. |
| bookings | نوع الحجز: `consultation` أو `assessment`. فيه **نموذج الاستقبال** (اسم مقدم الطلب وصلة قرابته، هاتف إضافي، نوع المشكلة، أولويات الأهل ومخاوفهم، الوسائل المساعدة، الطبيب المحوِّل، التقييمات السابقة). وفيه حالتان منفصلتان: قبول الاستقبال للطلب (`acceptance`) وحالة الموعد (`status`)، مع حالة الدفع. يُربط الحجز بالفترة المتاحة (`availability_slot_id`) وبالحجز الأصلي، فالتقييم يُحجز بعد الاستشارة. |

## 6. التقييمات (Milestones و Carolina)

**بنك الأسئلة**:

```
assessment_tools              ← milestones | carolina  (+ الأعمار التي تنطبق عليها الأداة، الوصف، المدة، السعر)
 ├─ assessment_tool_employee  ← الأخصائيون المؤهلون لإجراء الأداة
 ├─ assessment_age_groups     ← المستويات أو الفئات العمرية
 ├─ assessment_domains        ← المجالات (رمز مثل M, T، وتصنيفات أعلى عبر parent_id)
 │   └─ assessment_goals      ← الهدف العام
 │       └─ assessment_items  ← الأهداف الفرعية / المهارات + wording
 └─ assessment_score_options  ← سلّم الدرجات
```

| | Milestones (VB-MAPP) | Carolina |
|---|---|---|
| الأعمار التي تنطبق عليها | 0–48 شهرًا | 0–60 شهرًا |
| الفئات العمرية | 3 مستويات: 0–18، 18–30، 30–48 | 14 فئة: 0–3، 3–6 … حتى 60 |
| المجالات | 16 مجالًا برموز (الطلب M، التسمية T…) | 16 مجالًا ضمن تصنيفات (الشخصية والاجتماعية، المعرفية…) |
| الأهداف العامة | 35 هدفًا، لكل مستوى ومجال | هدف عام لكل مجال |
| البنود | 170 هدفًا فرعيًا | قرابة 450 مهارة (1-a، 1-b…) |
| الدرجات | `1`، `0.5`، `0` | `+`، `+/-`، `-`، `NA` |

**`assessment_items.wording`** هو الحقل الذي تُولَّد منه التقارير والخطة تلقائيًا. فيه نص لكل جنس ولكل درجة: نقطة قوة، نقطة ضعف، هدف للخطة، وطريقة التدريب. ويستخدم `{{name}}` في مكان اسم الطفل:

```json
{ "male":   { "title": "...", "practice": "...",
              "scores": { "1":   { "strength": "..." },
                          "0.5": { "strength": "...", "weakness": "...", "plan_goal": "أن يطلب {{name}} ..." },
                          "0":   { "weakness": "...", "plan_goal": "..." } } },
  "female": { "...": "نفس المفاتيح بصيغة المؤنث" } }
```

**إجراء التقييم**:

| الجدول | الوصف |
|---|---|
| consultations | الاستشارة: الحالة الصحية، الملاحظات (`findings`)، وتوصيات المستشار. منها تتولد التقييمات المطلوبة والتوصيات. |
| required_assessments | **التقييمات المطلوبة** و**توزيع التقييمات**: سبب الطلب (استشارة، طلب ولي الأمر، طلب الإدارة)، الأداة، الأخصائي المكلف، تاريخ الاستحقاق، الأولوية، والحالة (بما فيها `awaiting_payment`). التأخر يُحسب ولا يُخزَّن. |
| assessments | التقييم: العمر الزمني والنمائي، المجموع والنسبة، الحالة، الاعتماد، **الإرسال للأهل** (`sent_to_parent_at/by`) ووقت مشاهدتهم له. |
| assessment_results | درجة كل بند، و`include_in_plan` لتحويل البند إلى هدف في الخطة الفردية. |
| assessment_domain_scores | ملخص كل مجال، لرسم المخططات. |

## 7. التوصيات والتقارير والخطة الفردية

| الجدول | الوصف |
|---|---|
| recommendations | **التوصيات**: من استشارة أو من تقييم. |
| reports | **التقارير**: تقرير تقييم أو استشارة. مسودة ← موافقة ← نشر للأهل. |
| iep_plans / iep_goals | الخطة الفردية، وأهدافها مولّدة من بنود التقييم (`include_in_plan`). وثيقة تُعتمد وتُرسل للأهل، دون تتبع للتقدم. |

## 8. الاجتماعات والملاحظات والموافقات

| الجدول | الوصف |
|---|---|
| meetings / meeting_participants | الاجتماعات، بما فيها التي يطلبها ولي الأمر (`requested_by_type = parent`)، مع المحضر والقرارات. |
| parent_feedback | **ملاحظات أولياء الأمور**: شكوى أو اقتراح أو سؤال، مع الرد والمسؤول عن المتابعة. |
| approval_flows | **مسارات الموافقة**: مسار لكل عملية. المسارات المقترحة من سوا: `evaluation, plan, report, recommendation, leave, departure, overtime, parent_registration`. |
| approval_flow_stages | مراحل كل مسار، ولها إصدارات (`version`). لكل مرحلة: المعتمِدون (دور، طالب المعاملة، رئيس القسم، نائبه، المدير المباشر، مستخدم محدد، صلاحية، المكلَّف)، معتمِد بديل، مهلة بالساعات (عادية أو ساعات عمل)، تذكير دوري، ما يحدث عند انتهاء المهلة (لا شيء، اعتماد تلقائي، تصعيد)، ما يحدث عند الرفض (المرحلة السابقة، الأولى، مرحلة محددة، طالب المعاملة، إنهاء)، وقواعد التخطي. |
| approval_requests | معاملة جارية على أي سجل، مثبتة على إصدار المسار الذي بدأت به، فتعديل المسار لاحقًا لا يكسر المعاملات المفتوحة. منها صفحتا **الموافقات** و**معاملاتي المعلّقة**. |
| approval_actions | سجل كامل بكل قرار أو تعليق أو تصعيد أو اعتماد تلقائي. |

مثال على مسار `evaluation` في سوا: (1) اعتماد رئيس القسم، وبديله نائبه ← (2) اعتماد طالب التقييم أو المشرف الفني، خلال 72 ساعة مع تذكير كل 24 ساعة، واعتماد تلقائي عند انتهاء المهلة، وتُتخطى هذه المرحلة إذا كان طالب التقييم قد اعتمد مسبقًا.

## 9. الإشعارات

`notifications` (جدول Laravel القياسي، و`data` فيه `kind, title, message, url`)، `device_tokens`، `notification_preferences`، `announcements`.

## 10. موقع الزوار والإعدادات

| الجدول | الوصف |
|---|---|
| pages / page_sections | صفحات مبنية من أقسام، مع SEO. |
| faqs, testimonials, gallery_items, contact_messages | محتوى الموقع ورسائل «تواصل معنا». |
| settings | مجموعات الإعدادات: `general` (الاسم، الوصف، الشعار)، `branding` (اللون الأساسي والثانوي)، `contact` (رقمان للتواصل، البريد، العنوان، رابط الموقع على الخريطة)، `social` (يوتيوب، فيسبوك، إنستغرام…)، `booking`، `notifications`، `seo`. |

---

## مخطط العلاقات (ERD)

المخطط الكامل لكل الجداول والأعمدة في [teflora-schema.eraser](teflora-schema.eraser): انسخه في Eraser من **New Diagram ← Entity Relationship ← Diagram as code**.
عند تعديل أي migration يُعاد توليده بالسكربت نفسه، ليبقى المخطط مطابقًا للكود. المخطط المبسّط أدناه للنظرة السريعة فقط.

```mermaid
erDiagram
    users ||--o| employees : "profile"
    users ||--o| guardians : "profile"
    users }o--o{ roles : model_has_roles
    roles }o--o{ permissions : role_has_permissions

    departments ||--o{ employees : ""
    positions ||--o{ employees : ""
    positions ||--o{ positions : "reports to"
    shifts ||--o{ employees : ""
    shifts ||--o{ working_hours : ""
    employees ||--o{ availability_slots : ""
    employees ||--o{ leave_requests : ""

    guardians }o--o{ children : child_guardian
    children ||--o{ child_staff_assignments : ""
    employees ||--o{ child_staff_assignments : "consultant / therapist"

    availability_slots ||--o{ bookings : ""
    children ||--o{ bookings : ""
    bookings ||--o| consultations : ""
    consultations ||--o{ required_assessments : ""
    consultations ||--o{ recommendations : ""

    assessment_tools }o--o{ employees : "qualified assessors"
    assessment_tools ||--o{ assessment_age_groups : ""
    assessment_tools ||--o{ assessment_domains : ""
    assessment_domains ||--o{ assessment_goals : ""
    assessment_goals ||--o{ assessment_items : ""
    assessment_tools ||--o{ assessment_score_options : ""

    required_assessments |o--o| assessments : "fulfilled by"
    children ||--o{ assessments : ""
    assessments ||--o{ assessment_results : ""
    assessment_items ||--o{ assessment_results : ""
    assessments ||--o{ assessment_domain_scores : ""
    assessments ||--o{ reports : ""
    assessments ||--o{ iep_plans : ""
    iep_plans ||--o{ iep_goals : ""

    approval_flows ||--o{ approval_flow_stages : ""
    approval_flows ||--o{ approval_requests : ""
    approval_requests ||--o{ approval_actions : ""

    meetings ||--o{ meeting_participants : ""
    guardians ||--o{ parent_feedback : ""
    pages ||--o{ page_sections : ""
```

جداول متعددة الأشكال تتصل بأي جدول: `approval_requests`، `attachments`، `activity_logs`، `notifications`.

## ما في سوا ولم يُضمَّن (خارج النطاق المطلوب)

المحاسبة (الأقساط، سندات القبض، القيود)، المواصلات والرحلات، التوظيف (الوظائف الشاغرة والمرشحون والمقابلات)، الرواتب والخصومات والسلف، عقود الأهل والموظفين، برامج الحمام والطعام، وأدوات التقييم الأخرى (ABLLS، M-CHAT، QFBA، Barriers، Transition، الملف الحسي). كلها يمكن إضافتها لاحقًا كوحدات منفصلة دون تعديل الجداول الحالية. أدوات التقييم الأخرى بالذات لا تحتاج إلا بيانات جديدة في بنك الأسئلة.

## خطوات لاحقة مقترحة

1. `composer require spatie/laravel-permission spatie/laravel-translatable` (بدون نشر الـ migrations)، ثم `php artisan install:api`، مع حذف الـ migration المكرر لـ `personal_access_tokens`.
2. Seeders: الأدوار والصلاحيات، مسارات الموافقة، أداتا التقييم (Milestones وCarolina) مع الفئات والمجالات وسلّم الدرجات، الإعدادات الافتراضية.
