# واجهات بوابة ولي الأمر (Parent Portal API)

كل ما في هذا الملف مأخوذ من النظام كما هو الآن: الحقول وقواعدها من الـ Requests، وأشكال الرد مأخوذة من ردود حقيقية للنظام.

---

## أولًا: قواعد عامة لكل الطلبات

**الرابط الأساسي:** `https://teflora.mohammadfalah.xyz/api`

**الـ Headers في كل طلب:**

| Header | القيمة | ملاحظة |
|---|---|---|
| `Authorization` | `Bearer {token}` | التوكن من تسجيل دخول ولي الأمر |
| `Accept` | `application/json` | إجباري، حتى تأتي الأخطاء بصيغة JSON |
| `Accept-Language` | `ar` أو `en` | لغة الرسائل ورسائل الأخطاء (الافتراضي العربية) |
| `Content-Type` | `application/json` | ما عدا رفع الملفات: `multipart/form-data` |

**شكل كل رد ناجح:**
```json
{
  "success": true,
  "message": "Done successfully",
  "data": { },
  "meta": null,
  "errors": null,
  "reason": null
}
```

**أشكال الأخطاء:**

| الكود | متى | `reason` |
|---|---|---|
| `401` | التوكن غير موجود أو منتهٍ | `unauthenticated` |
| `403` | الحساب ليس حساب ولي أمر | `forbidden` |
| `404` | العنصر غير موجود، **أو ليس لولي الأمر هذا** (لا يرى أطفال غيره أبدًا) | `not_found` |
| `422` | خطأ في الحقول؛ الأخطاء لكل حقل في `errors` | `validation_failed` |
| `409` / `422` | مخالفة قاعدة عمل (مثلًا طلب مفتوح موجود)؛ الواجهة تقرر بناءً على `reason` | حسب الحالة (مذكورة تحت كل API) |

مثال خطأ 422:
```json
{
  "success": false,
  "message": "البيانات المدخلة غير صحيحة",
  "data": null,
  "meta": null,
  "errors": {
    "first_name": ["حقل الاسم الأول مطلوب."],
    "date_of_birth": ["حقل تاريخ الميلاد مطلوب."]
  },
  "reason": "validation_failed"
}
```

مثال خطأ 404:
```json
{ "success": false, "message": "العنصر المطلوب غير موجود", "data": null, "meta": null, "errors": null, "reason": "not_found" }
```

**التواريخ:**
- `date_of_birth` وأمثالها بصيغة `YYYY-MM-DD`.
- الطوابع الزمنية (`created_at`...) بتوقيت UTC بصيغة ISO 8601.
- أوقات المواعيد تأتي مرتين: `starts_at` بتوقيت UTC، و`local.date` و`local.time` بتوقيت المركز (الأردن). **اعرض للمستخدم `local` دائمًا.**

---

## ثانيًا: الأطفال

### 1) عرض كل أطفال ولي الأمر

```
GET /api/me/children
```

لا يوجد Body ولا Params. يرجع أطفال ولي الأمر المسجّل فقط، الأحدث أولًا.

**الرد (200):**
```json
{
  "success": true,
  "message": "Done successfully",
  "data": [
    {
      "id": 1,
      "file_no": "C-00001",
      "full_name": "يزن أحمد يوسف منصور",
      "first_name": "يزن",
      "date_of_birth": "2022-03-10",
      "age_months": 57,
      "gender": "male",
      "birth_place": "عمّان",
      "national_id": "2000123456",
      "nationality": "أردني",
      "address": "عمّان - خلدا",
      "guardian": { "id": 2, "name": "أحمد يوسف منصور", "email": "ahmad@example.com", "phone": "0791112222" },
      "attachments_count": 1,
      "created_at": "2026-12-19T06:00:00+00:00",
      "updated_at": "2026-12-19T06:00:00+00:00"
    }
  ],
  "meta": null,
  "errors": null,
  "reason": null
}
```

| الحقل | المعنى |
|---|---|
| `file_no` | رقم ملف الطفل، يولّده النظام |
| `full_name` | الاسم الأول + اسم ولي الأمر (يبنيه النظام) |
| `age_months` | العمر بالأشهر (57 = 4 سنوات و9 أشهر) |
| `gender` | `male` أو `female` |

---

### 2) إنشاء طفل

```
POST /api/me/children
Content-Type: application/json
```

**الحقول:**

| الحقل | النوع | إجباري | القواعد |
|---|---|---|---|
| `first_name` | نص | ✅ نعم | الاسم الأول فقط، 50 حرفًا كحد أقصى. باقي الاسم يُؤخذ من اسم ولي الأمر |
| `date_of_birth` | تاريخ `YYYY-MM-DD` | ✅ نعم | ليس في المستقبل، وبعد 1990-01-01 |
| `gender` | نص | ✅ نعم | `male` أو `female` فقط |
| `birth_place` | نص | ✅ نعم | 100 حرف كحد أقصى |
| `national_id` | نص | ✅ نعم | 30 حرفًا كحد أقصى، **لا يتكرر** بين الأطفال |
| `nationality` | نص | ✅ نعم | 50 حرفًا كحد أقصى |
| `address` | نص | ✅ نعم | 255 حرفًا كحد أقصى |

> لا تُرسل `guardian_id`: ولي الأمر هو دائمًا صاحب التوكن، وأي قيمة تُرسل تُتجاهل.

**مثال Body:**
```json
{
  "first_name": "يزن",
  "date_of_birth": "2022-03-10",
  "gender": "male",
  "birth_place": "عمّان",
  "national_id": "2000123456",
  "nationality": "أردني",
  "address": "عمّان - الجبيهة"
}
```

**الرد (201):** الطفل كاملًا كما في «عرض معلومات الطفل» (البند 4)، والقوائم فيه فارغة.
```json
{
  "success": true,
  "message": "Created successfully",
  "data": {
    "id": 1,
    "file_no": "C-00001",
    "full_name": "يزن أحمد يوسف منصور",
    "first_name": "يزن",
    "date_of_birth": "2022-03-10",
    "age_months": 57,
    "gender": "male",
    "birth_place": "عمّان",
    "national_id": "2000123456",
    "nationality": "أردني",
    "address": "عمّان - الجبيهة",
    "guardian": { "id": 2, "name": "أحمد يوسف منصور", "email": "ahmad@example.com", "phone": "0791112222" },
    "attachments_count": 0,
    "attachments": [],
    "created_by": { "id": 2, "name": "أحمد يوسف منصور" },
    "created_at": "2026-12-19T06:00:00+00:00",
    "updated_at": "2026-12-19T06:00:00+00:00"
  },
  "meta": null, "errors": null, "reason": null
}
```

**الأخطاء:** `422` مع `errors` لكل حقل ناقص أو خاطئ، ومنها رقم وطني مكرر.

---

### 3) تعديل طفل

```
PATCH /api/me/children/{child_id}
Content-Type: application/json
```

أرسل **فقط الحقول التي تتغير**. القواعد نفسها قواعد الإنشاء، لكن لا شيء إجباري. الرقم الوطني يمكن أن يبقى كما هو (لا يُعدّ مكررًا مع نفسه).

لا يمكن تغيير ولي الأمر من البوابة، فأي `guardian_id` يُرسل يُتجاهل.

**مثال Body:**
```json
{
  "address": "عمّان - خلدا"
}
```

**الرد (200):** `"message": "Updated successfully"` والطفل بكل معلوماته كما في البند 4.

**الأخطاء:**
- `404` إذا لم يكن الطفل لولي الأمر هذا.
- `422` لخطأ في حقل.

---

### 4) عرض كل معلومات الطفل وكل ما له في النظام

```
GET /api/me/children/{child_id}
```

يرجع في طلب واحد:
- بيانات الطفل.
- مرفقاته.
- كل طلبات الاستشارة الخاصة به، ومع كل طلب موعده الحالي أو طلب الوقت الخاص إن وُجد.
- كل مواعيده، السابقة والقادمة.

**الرد (200):**
```json
{
  "success": true,
  "message": "Done successfully",
  "data": {
    "id": 1,
    "file_no": "C-00001",
    "full_name": "يزن أحمد يوسف منصور",
    "first_name": "يزن",
    "date_of_birth": "2022-03-10",
    "age_months": 57,
    "gender": "male",
    "birth_place": "عمّان",
    "national_id": "2000123456",
    "nationality": "أردني",
    "address": "عمّان - خلدا",
    "guardian": { "id": 2, "name": "أحمد يوسف منصور", "email": "ahmad@example.com", "phone": "0791112222" },

    "attachments_count": 1,
    "attachments": [
      {
        "id": 1,
        "title": "تقرير طبي",
        "original_name": "report.pdf",
        "mime_type": "application/pdf",
        "size": 122880,
        "uploaded_by": { "id": 2, "name": "أحمد يوسف منصور" },
        "created_at": "2026-12-19T06:00:00+00:00",
        "updated_at": "2026-12-19T06:00:00+00:00"
      }
    ],

    "consultation_requests": [
      {
        "id": 1,
        "reference": "R-00001",
        "status": "booked",
        "main_concern": "لا يتكلم جملًا كاملة ويغضب بسرعة",
        "noticed_since": "منذ سنة",
        "previous_diagnosis": null,
        "expectations": "معرفة إن كان يحتاج جلسات نطق",
        "review_note": "نرحب بكم",
        "reviewed_at": "2026-12-19T06:00:00+00:00",
        "appointment": {
          "id": 1,
          "reference": "A-00001",
          "status": "scheduled",
          "starts_at": "2026-12-20T06:00:00+00:00",
          "ends_at": "2026-12-20T06:30:00+00:00",
          "local": { "date": "2026-12-20", "time": "09:00", "end_time": "09:30", "weekday": 0 },
          "consultant": { "id": 1, "name": "د. سارة الخطيب" },
          "fee": 25,
          "currency": "JOD",
          "paid": false,
          "payment_method": null,
          "paid_at": null,
          "status_reason": null,
          "status_changed_at": null,
          "reschedule_count": 0,
          "reminder_sent_at": null,
          "parent_can_change": true,
          "parent_can_cancel": true,
          "created_at": "2026-12-19T06:00:00+00:00",
          "updated_at": "2026-12-19T06:00:00+00:00"
        },
        "custom_time_request": null,
        "created_at": "2026-12-19T06:00:00+00:00",
        "updated_at": "2026-12-19T06:00:00+00:00"
      }
    ],

    "appointments": [
      {
        "id": 1,
        "reference": "A-00001",
        "status": "scheduled",
        "starts_at": "2026-12-20T06:00:00+00:00",
        "ends_at": "2026-12-20T06:30:00+00:00",
        "local": { "date": "2026-12-20", "time": "09:00", "end_time": "09:30", "weekday": 0 },
        "consultant": { "id": 1, "name": "د. سارة الخطيب" },
        "consultation_request": { "id": 1, "reference": "R-00001" },
        "fee": 25,
        "currency": "JOD",
        "paid": false,
        "payment_method": null,
        "paid_at": null,
        "status_reason": null,
        "status_changed_at": null,
        "reschedule_count": 0,
        "reminder_sent_at": null,
        "parent_can_change": true,
        "parent_can_cancel": true,
        "created_at": "2026-12-19T06:00:00+00:00",
        "updated_at": "2026-12-19T06:00:00+00:00"
      }
    ],

    "created_by": { "id": 2, "name": "أحمد يوسف منصور" },
    "created_at": "2026-12-19T06:00:00+00:00",
    "updated_at": "2026-12-19T06:00:00+00:00"
  },
  "meta": null, "errors": null, "reason": null
}
```

**حالات طلب الاستشارة (`consultation_requests[].status`):**

| القيمة | المعنى | ما يعرضه التطبيق |
|---|---|---|
| `pending` | بانتظار رد المركز | «طلبك قيد المراجعة» (لا تعديل ولا إلغاء) |
| `accepted` | قُبل، ولم يُحجز موعد بعد | زر «احجز موعدًا»، وزر «لم أجد وقتًا مناسبًا» |
| `booked` | له موعد (في `appointment`) | تفاصيل الموعد |
| `rejected` | رُفض (السبب في `review_note`) | يستطيع ولي الأمر تقديم طلب جديد |
| `closed` | انتهت الاستشارة | — |

- `custom_time_request` لا يكون `null` إلا إذا أرسل ولي الأمر طلب وقت خاص ما زال بانتظار المركز. شكله: `{ "id", "reference", "preferred_times" }`.

**حالات الموعد (`status`):**

| القيمة | المعنى |
|---|---|
| `scheduled` | مجدول |
| `postponed` | أجّله المركز؛ على ولي الأمر اختيار وقت جديد (السبب في `status_reason`) |
| `cancelled` | ملغى (السبب في `status_reason` إن ألغاه المركز) |
| `missed` | لم يحضر |
| `in_progress` | الاستشارة جارية الآن |
| `completed` | انتهت الاستشارة، ونتيجتها في `consultation` |

- `parent_can_change` و`parent_can_cancel`: هل يظهر لولي الأمر زر التغيير أو الإلغاء الآن. تكون `true` إذا بقي على الموعد أكثر من 24 ساعة، أو إذا كان الموعد مؤجلًا.
- `fee` تساوي `null` إذا لم تُحدَّد رسوم. الدفع يتم في المركز، و`paid` تصبح `true` بعد أن يسجّله الموظف.
- `local.weekday` رقم اليوم من 0 (الأحد) إلى 6 (السبت).
- `consultation`: نتيجة الاستشارة (شكلها في البند 15). تكون `null` حتى ينهي المستشار الاستشارة، فولي الأمر لا يرى المسودة أبدًا.

> **التقييمات:** المفتاح `assessments` فيه تقييمات Milestone للطفل بشكل عنصر القائمة في البند 16 (الأحدث أولًا)، والنتيجة نفسها تُفتح من البند 16.
>
> **التقارير:** المفتاح `reports` فيه تقارير الطفل التي اعتمدها المركز وأرسلها فقط، بشكل عنصر القائمة في البند 17. يُفتح التقرير من البند 17.

**الأخطاء:** `404` إذا لم يكن الطفل لولي الأمر هذا.

---

### 5) رفع مرفق للطفل

```
POST /api/me/children/{child_id}/attachments
Content-Type: multipart/form-data
```

| الحقل | النوع | إجباري | القواعد |
|---|---|---|---|
| `file` | ملف | ✅ نعم | `pdf` أو `jpg` أو `jpeg` أو `png` أو `webp`، وحجمه 10 ميغابايت كحد أقصى |
| `title` | نص | لا | عنوان للملف، 150 حرفًا كحد أقصى |

للطفل 10 مرفقات كحد أقصى.

**الرد (201):**
```json
{
  "success": true,
  "message": "Created successfully",
  "data": {
    "id": 1,
    "title": "تقرير طبي",
    "original_name": "report.pdf",
    "mime_type": "application/pdf",
    "size": 122880,
    "uploaded_by": { "id": 2, "name": "أحمد يوسف منصور" },
    "created_at": "2026-12-19T06:00:00+00:00",
    "updated_at": "2026-12-19T06:00:00+00:00"
  },
  "meta": null, "errors": null, "reason": null
}
```

**الأخطاء:**
- `422` بـ `reason: "attachments_limit"` إذا وصل الطفل إلى 10 مرفقات (والحد في `data.max`).
- `422` لنوع أو حجم ملف غير مسموح.
- `404` إذا لم يكن الطفل لولي الأمر هذا.

---

### 6) تحميل مرفق

```
GET /api/me/children/{child_id}/attachments/{attachment_id}
```

يرجع **الملف نفسه** وليس JSON، مع `Content-Disposition: attachment` واسم الملف الأصلي. في التطبيق استخدم `responseType: 'blob'`.

**الأخطاء:** `404` إذا لم يكن الطفل أو المرفق لولي الأمر هذا.

---

## ثالثًا: استشارات الطفل ومواعيده (ما يفعله ولي الأمر)

### 7) طلب استشارة لطفل

```
POST /api/me/children/{child_id}/consultation-requests
Content-Type: application/json
```

| الحقل | النوع | إجباري | القواعد |
|---|---|---|---|
| `main_concern` | نص | ✅ نعم | سبب الطلب وما يلاحظه على الطفل، من 10 إلى 3000 حرف |
| `noticed_since` | نص | لا | متى لوحظ ذلك، 150 حرفًا كحد أقصى |
| `previous_diagnosis` | نص | لا | تشخيص أو علاج سابق، 2000 حرف كحد أقصى |
| `expectations` | نص | لا | ما يتوقعه من الاستشارة، 2000 حرف كحد أقصى |

**مثال Body:**
```json
{
  "main_concern": "لا يتكلم جملًا كاملة ويغضب بسرعة",
  "noticed_since": "منذ سنة",
  "previous_diagnosis": null,
  "expectations": "معرفة إن كان يحتاج جلسات نطق"
}
```

**الرد (201):** الطلب بالشكل نفسه الموجود في `consultation_requests` في البند 4، و`status: "pending"`.

**الأخطاء:** `409` بـ `reason: "open_request_exists"` إذا كان للطفل طلب مفتوح (pending أو accepted أو booked). رقم ذلك الطلب في `data.request_id`.

### 8) طلبات الاستشارة لكل الأطفال

```
GET /api/me/consultation-requests
GET /api/me/consultation-requests/{request_id}
```

الأول قائمة بكل الطلبات، والثاني طلب واحد، وكلاهما بالشكل نفسه الموجود في البند 4.

### 9) الأوقات المتاحة للحجز

```
GET /api/me/appointment-slots
```

**الرد (200):** الأيام المتاحة خلال الثلاثين يومًا القادمة بتوقيت المركز، دون أسماء المستشارين.
```json
{
  "success": true,
  "message": "Done successfully",
  "data": {
    "days": [
      { "date": "2026-12-20", "times": ["09:00", "09:30", "10:00"] },
      { "date": "2026-12-27", "times": ["09:00", "09:30"] }
    ],
    "slot_minutes": 30,
    "fee": 25,
    "currency": "JOD",
    "timezone": "Asia/Amman"
  },
  "meta": null, "errors": null, "reason": null
}
```

### 10) حجز موعد

```
POST /api/me/consultation-requests/{request_id}/appointment
```

| الحقل | النوع | إجباري | القواعد |
|---|---|---|---|
| `starts_at` | نص `YYYY-MM-DD HH:MM` | ✅ نعم | بتوقيت المركز، ويجب أن يكون أحد الأوقات من البند 9 |

**مثال Body:**
```json
{ "starts_at": "2026-12-20 09:00" }
```

**الرد (201):** الموعد بالشكل نفسه الموجود في `appointments` في البند 4.

**الأخطاء:**
- `409` بـ `reason: "not_bookable"`: الطلب ليس `accepted`.
- `409` بـ `reason: "slot_unavailable"`: الوقت حُجز للتو أو ليس من الأوقات المتاحة. أعد تحميل الأوقات.

### 11) لم أجد وقتًا مناسبًا (طلب وقت خاص)

```
POST /api/me/consultation-requests/{request_id}/custom-time
```

| الحقل | النوع | إجباري | القواعد |
|---|---|---|---|
| `preferred_times` | نص | ✅ نعم | متى يستطيع الحضور، من 5 إلى 1000 حرف |

**مثال Body:**
```json
{ "preferred_times": "أي يوم من الأحد إلى الأربعاء بعد الساعة 4 عصرًا" }
```

**الرد (201):**
```json
{
  "success": true,
  "message": "Created successfully",
  "data": {
    "id": 1,
    "reference": "T-00001",
    "status": "pending",
    "preferred_times": "أي يوم من الأحد إلى الأربعاء بعد الساعة 4 عصرًا",
    "handled_at": null,
    "created_at": "2026-12-19T06:00:00+00:00",
    "updated_at": "2026-12-19T06:00:00+00:00"
  },
  "meta": null, "errors": null, "reason": null
}
```

**الأخطاء:**
- `409` بـ `reason: "not_bookable"`: الطلب ليس `accepted`.
- `409` بـ `reason: "custom_request_exists"`: يوجد طلب وقت خاص بانتظار المركز.

### 12) مواعيدي

```
GET /api/me/appointments
GET /api/me/appointments/{appointment_id}
```

الأول قائمة بكل المواعيد، الأحدث أولًا، والثاني موعد واحد. الشكل هو نفسه شكل `appointments` في البند 4، مع زيادة `child` و`guardian`.

### 13) تغيير وقت الموعد

```
PATCH /api/me/appointments/{appointment_id}
```

| الحقل | النوع | إجباري | القواعد |
|---|---|---|---|
| `starts_at` | نص `YYYY-MM-DD HH:MM` | ✅ نعم | أحد الأوقات المتاحة من البند 9 |

يُسمح به قبل الموعد بـ 24 ساعة على الأقل، أو في أي وقت إذا كان الموعد مؤجلًا (`postponed`).

**الرد (200):** الموعد بعد التغيير، و`reschedule_count` يزيد واحدًا.

**الأخطاء:**
- `409` بـ `reason: "too_late_to_change"` (عدد الساعات في `data.hours`).
- `409` بـ `reason: "slot_unavailable"`.
- `409` بـ `reason: "wrong_status"`.

### 14) إلغاء الموعد

```
POST /api/me/appointments/{appointment_id}/cancel
```

لا يوجد Body. يُسمح به قبل الموعد بـ 24 ساعة على الأقل. بعد الإلغاء يعود طلب الاستشارة إلى `accepted` ليحجز ولي الأمر من جديد.

**الرد (200):** الموعد و`status: "cancelled"`.

**الأخطاء:** `409` بـ `reason: "too_late_to_change"` أو `"wrong_status"`.

---

### 15) نتائج الاستشارات

```
GET /api/me/consultations
GET /api/me/consultations/{appointment_id}
```

الأول قائمة بكل الاستشارات التي انتهت لكل الأطفال، الأحدث أولًا. والثاني استشارة واحدة، ويرجع `404` إذا لم تنتهِ بعد أو لم تكن لولي الأمر هذا. لا يوجد Body ولا Params.

الشكل هو شكل الموعد نفسه في البند 4، ونتيجة الاستشارة في `consultation`:

```json
{
  "success": true,
  "message": "Done successfully",
  "data": {
    "id": 1,
    "reference": "A-00001",
    "status": "completed",
    "local": { "date": "2026-12-20", "time": "09:00", "end_time": "09:30", "weekday": 0 },
    "child": { "id": 1, "file_no": "C-00001", "full_name": "يزن أحمد يوسف منصور", "gender": "male", "age_months": 57 },
    "consultant": { "id": 1, "name": "د. سارة الخطيب" },
    "consultation_request": { "id": 1, "reference": "R-00001" },
    "consultation": {
      "id": 1,
      "health": "السمع والنظر سليمان، يُنصح بفحص لوز.",
      "consultant_recommendations": "جلسات نطق مرتين أسبوعيًا.",
      "home_recommendations": ["اقرأ له قصة كل يوم", "قلّل وقت الشاشة"],
      "notes": "تعاون جيد خلال الجلسة.",
      "needs_assessment": true,
      "assessment_note": "تأخر لغوي واضح",
      "finished": true,
      "started_at": "2026-12-20T05:40:00+00:00",
      "finished_at": "2026-12-20T06:25:00+00:00",
      "created_at": "2026-12-20T05:40:00+00:00",
      "updated_at": "2026-12-20T06:25:00+00:00"
    }
  },
  "meta": null, "errors": null, "reason": null
}
```

| الحقل | ما يعرضه التطبيق |
|---|---|
| `health` | «التوصيات الصحية والنمائية» (نص، وقد يكون `null`) |
| `consultant_recommendations` | «توصيات المستشار» (نص، وقد يكون `null`) |
| `home_recommendations` | «التوصيات المنزلية»: قائمة، كل عنصر توصية مستقلة (قد تكون فارغة) |
| `notes` | «ملاحظات المستشار» (نص، وقد يكون `null`) |
| `needs_assessment` | `true` إذا أوصى المستشار بتقييم Milestone للطفل |
| `assessment_note` | سبب التقييم أو ما يُركَّز عليه (اختياري) |

اعرض فقط الأجزاء التي ليست فارغة. النصوص فيها أسطر جديدة (`\n`)، فاعرضها كما هي (`white-space: pre-line`).

---

### 16) تقييمات Milestone ونتائجها

```
GET /api/me/assessments
GET /api/me/assessments/{assessment_id}
```

لا يحجز ولي الأمر موعد التقييم ولا يغيّره: يحجزه موظف المركز بعد أن يوصي المستشار بالتقييم، ويصل ولي الأمر إشعار (بريد + بوابة) عند الحجز وعند كل تغيير. الأول قائمة بكل تقييمات أطفاله (الأحدث أولًا)، والثاني تقييم واحد مع نتيجته. لا يوجد Body ولا Params. تقييم ليس لولي الأمر هذا يرجع `404`.

**القائمة** (`data` مصفوفة، كل عنصر بهذا الشكل):

```json
{
  "id": 1,
  "reference": "M-00001",
  "status": "incomplete",
  "starts_at": "2026-12-20T06:00:00+00:00",
  "ends_at": "2026-12-20T07:00:00+00:00",
  "local": { "date": "2026-12-20", "time": "09:00", "end_time": "10:00", "weekday": 0 },
  "child": { "id": 1, "file_no": "C-00001", "full_name": "يزن أحمد يوسف منصور", "gender": "male", "age_months": 57 },
  "specialist": { "id": 3, "name": "هدى الخطيب" },
  "mode": "new",
  "color": "00B8D9",
  "levels_done": [
    { "id": 1, "number": 1, "name": "المستوى الأول", "done_at": "2026-12-20T07:00:00+00:00" }
  ],
  "status_reason": null,
  "started_at": "2026-12-20T05:55:00+00:00",
  "closed_at": null
}
```

| `status` | المعنى لولي الأمر |
|---|---|
| `scheduled` | موعد محدد (اعرض `local.date` و `local.time`) |
| `postponed` | مؤجل، وسيُحدَّد وقت جديد (`status_reason` السبب إن وُجد) |
| `in_progress` | التقييم يجري الآن (لا نتيجة بعد) |
| `incomplete` | أُنجز جزء من المستويات وسيُستكمل الباقي لاحقًا: نتيجة المستويات المنجزة متاحة |
| `completed` | انتهى بكل المستويات الثلاثة |
| `finished` | انتهى بالمستويات المنجزة فقط (أغلقه الأخصائي) |
| `missed` / `cancelled` | لم يُحضَر / أُلغي (`status_reason` السبب إن وُجد) |

النتيجة متاحة إذا كانت `levels_done` غير فارغة.

**تقييم واحد مع نتيجته:**

```json
{
  "success": true,
  "message": "Done successfully",
  "data": {
    "assessment": { "id": 1, "reference": "M-00001", "status": "incomplete", "...": "نفس شكل عنصر القائمة" },
    "remaining_levels": [
      { "id": 2, "number": 2, "name": "المستوى الثاني" },
      { "id": 3, "number": 3, "name": "المستوى الثالث" }
    ],
    "levels": [
      {
        "id": 1,
        "number": 1,
        "name": "المستوى الأول",
        "score": 1.5,
        "max": 2,
        "domains": [
          {
            "id": 1,
            "name": "الطلب",
            "symbol": "Mand",
            "chart_title": null,
            "score": 1.5,
            "max": 2,
            "items": [
              { "id": 1, "number": 1, "title": "يطلب يزن شيئًا يريده بالكلام", "total": 1, "lower_color": "00B8D9", "upper_color": "00B8D9" },
              { "id": 2, "number": 2, "title": "يطلب يزن بكلمتين", "total": 0.5, "lower_color": "00B8D9", "upper_color": null }
            ]
          }
        ],
        "summary": [
          {
            "symbol": "Mand",
            "name": "الطلب",
            "strengths": ["يطلب يزن ما يريده بالكلام"],
            "weaknesses": ["يحتاج يزن إلى دعم ليطلب بكلمتين"],
            "practice": ["شجّع يزن على طلب ما يريده بكلمتين قبل أن تعطيه"]
          }
        ]
      }
    ]
  },
  "meta": null, "errors": null, "reason": null
}
```

| الحقل | ما يعرضه التطبيق |
|---|---|
| `levels` | المستويات المنجزة فقط (مرتبة من الأول). فارغة إذا لم يُنجز شيء بعد |
| `levels[].score` / `max` | درجة المستوى من أصل عدد بنوده (مثل «1.5 من 15») |
| `levels[].domains` | أعمدة الرسم البياني: عمود لكل مجال، فوقه `symbol` و `chart_title` (أو `name` إن كان `null`) |
| `domains[].items` | مربعات العمود من الأسفل للأعلى (البند 1 في الأسفل). `number` رقم البند على المحور (المستوى 2 يبدأ من 6، والمستوى 3 من 11) |
| `items[].lower_color` | لون النصف السفلي من المربع (Hex بدون `#`)، أو `null` إذا كان فارغًا |
| `items[].upper_color` | لون النصف العلوي، أو `null` إذا كان فارغًا |
| `summary` | جدول لكل مجال: `strengths` نقاط القوة، `weaknesses` نقاط الاحتياج، `practice` مقترحات للتدريب في البيت. النصوص جاهزة باسم الطفل وحسب جنسه |
| `remaining_levels` | المستويات التي لم تُقيَّم بعد (لعرض «سيُستكمل لاحقًا» عند `incomplete`) |

**الرسم البياني:** النصف السفلي يُلوَّن عند ½ والعلوي عند 1. قد يختلف لونا المربع الواحد: عندما يكمل تقييمٌ جديد تقييمًا سابقًا، يبقى النصف السفلي بلون التقييم السابق ويأخذ العلوي لون التقييم الجديد. لون التقييم الحالي في `assessment.color`. ألوان إطار المستويات كما في نموذج VB-MAPP: المستوى 1 `#d64545`، والمستوى 2 `#3f9b3f`، والمستوى 3 `#4b4fc4`.

### 17) تقارير الحالة

يكتب المركز لكل طفل تقرير حالة كاملًا: معلومات الطفل وولي الأمر، الاستشارات ونتائجها، نتائج تقييم Milestone مع الرسم، نقاط القوة والاحتياج، الخلاصة، وفريق العمل بتوقيعاتهم. يصل التقرير لولي الأمر فقط بعد أن يعتمده المركز (مع إشعار `report_ready` وبريد). قد يكون للطفل أكثر من تقرير.

```
GET /api/me/reports
GET /api/me/reports/{report_id}
```

**القائمة (200):** كل تقارير أطفال ولي الأمر المعتمدة، الأحدث اعتمادًا أولًا.
```json
{
  "success": true,
  "message": "Done successfully",
  "data": [
    {
      "id": 4,
      "reference": "RP-00004",
      "status": "final",
      "sent": true,
      "child": { "id": 1, "file_no": "C-00001", "full_name": "يزن أحمد يوسف منصور", "first_name": "يزن", "gender": "male", "guardian": null },
      "consultations_count": 1,
      "assessments_count": 1,
      "created_by": { "id": 3, "name": "سارة" },
      "updated_by": { "id": 3, "name": "سارة" },
      "finalized_by": { "id": 1, "name": "المدير" },
      "finalized_at": "2026-12-18T09:00:00+00:00",
      "created_at": "2026-12-17T08:00:00+00:00",
      "updated_at": "2026-12-18T09:00:00+00:00"
    }
  ],
  "meta": null, "errors": null, "reason": null
}
```

- اعرض التاريخ من `finalized_at` (تاريخ آخر اعتماد).
- تجاهل `status`: قد يفتح المركز التقرير للتعديل فيصبح `draft`، لكن ولي الأمر يبقى يرى آخر نسخة معتمدة كما هي حتى يُعتمد من جديد (ويصله إشعار `report_updated`).

**التقرير (200):** يرجع ثلاثة أجزاء: `report` (بشكل عنصر القائمة)، و`data` (المعلومات من النظام)، و`content` (ما كتبه المركز في التقرير). كلاهما من آخر نسخة معتمدة.
```json
{
  "success": true,
  "message": "Done successfully",
  "data": {
    "report": { "id": 4, "reference": "RP-00004", "status": "final", "...": "..." },
    "data": {
      "child": { "id": 1, "file_no": "C-00001", "full_name": "يزن أحمد يوسف منصور", "first_name": "يزن", "gender": "male", "date_of_birth": "2022-03-10", "age_months": 57, "birth_place": "عمّان", "national_id": "2000123456", "nationality": "أردني", "address": "عمّان - خلدا" },
      "guardian": { "id": 2, "name": "أحمد يوسف منصور", "email": "ahmad@example.com", "phone": "0791112222" },
      "consultations": [
        {
          "id": 2,
          "appointment_id": 4,
          "reference": "A-00004",
          "date": "2026-12-10",
          "consultant": { "id": 3, "name": "سارة", "specialization": "نطق ولغة" },
          "request": { "reference": "R-00002", "main_concern": "لا يتكلم إلا كلمات قليلة", "noticed_since": "عمر سنتين", "previous_diagnosis": null, "expectations": "أن يتكلم بجمل" },
          "health": "…",
          "consultant_recommendations": "…",
          "home_recommendations": ["…"],
          "notes": null,
          "needs_assessment": true,
          "assessment_note": "تقييم المستويات الثلاثة"
        }
      ],
      "assessments": [
        {
          "id": 1,
          "reference": "M-00001",
          "date": "2026-12-15",
          "status": "incomplete",
          "mode": "new",
          "color": "00B8D9",
          "specialist": { "id": 5, "name": "هدى", "specialization": "تحليل سلوك" },
          "remaining_levels": [{ "id": 3, "number": 3, "name": "المستوى الثالث" }],
          "levels": [ { "id": 1, "number": 1, "name": "المستوى الأول", "score": 6, "max": 15, "domains": ["…"], "summary": ["…"] } ]
        }
      ],
      "people": [
        { "id": 3, "name": "سارة", "specialization": "نطق ولغة", "signature": "data:image/png;base64,iVBORw0..." }
      ]
    },
    "content": {
      "case_description": "…",
      "consultations": {
        "2": { "health": "…", "consultant_recommendations": "…", "home_recommendations": ["…"], "notes": "…" }
      },
      "assessments": {
        "1": {
          "hidden_levels": [],
          "summary": {
            "1": [ { "symbol": "Mand", "name": "الطلب", "strengths": ["…"], "weaknesses": ["…"], "practice": ["…"] } ]
          }
        }
      },
      "conclusion": "…",
      "team": [ { "user_id": 3, "name": "سارة", "role": "المستشار", "specialty": "نطق ولغة" } ]
    }
  },
  "meta": null, "errors": null, "reason": null
}
```

**كيف يُعرض التقرير** (بالترتيب، مثل نسخة المركز):

| الجزء | من أين |
|---|---|
| الغلاف والمعلومات الشخصية وولي الأمر | `data.child` و `data.guardian` |
| وصف الحالة | `content.case_description` |
| مسار الطفل (جدول بالتاريخ) | `data.consultations` و `data.assessments` (التاريخ، المرجع، المستشار أو الأخصائي) |
| صفحة لكل استشارة | الرأس من `data.consultations[]` (المستشار، التاريخ، `request`). النصوص من `content.consultations[id]`؛ إن لم يوجد المفتاح فخذها من `data.consultations[]` نفسها |
| صفحة رسم لكل تقييم | `data.assessments[].levels`، بنفس طريقة الرسم في البند 16. **لا تعرض** المستويات التي رقمها `id` في `content.assessments[id].hidden_levels`. إذا كان `status` = `incomplete` اعرض «سيُستكمل لاحقًا» مع `remaining_levels` |
| نقاط القوة والاحتياج لكل مستوى ظاهر | `content.assessments[id].summary[level_id]`؛ إن لم يوجد فخذ `summary` المستوى من `data` |
| الخلاصة | `content.conclusion` (لا تعرضها إن كانت فارغة) |
| فريق العمل | `content.team`. التوقيع: ابحث في `data.people` عن نفس `user_id`، و`signature` صورة جاهزة (data URL) أو `null` |

- مفاتيح `content.consultations` و `content.assessments` هي `id` الاستشارة أو التقييم كنص (`"2"`).
- **PDF:** يحفظ ولي الأمر التقرير PDF بطباعة الصفحة نفسها من التطبيق (لا يوجد ملف PDF من الخادم).

**الأخطاء:** `404` إذا لم يكن التقرير لأحد أطفال ولي الأمر، أو لم يُعتمد ويُرسل بعد.

---

## رابعًا: الإشعارات

```
GET  /api/me/notifications?per_page=20
POST /api/me/notifications/{notification_id}/read
POST /api/me/notifications/read-all
```

**رد القائمة (200):**
```json
{
  "success": true,
  "message": "Done successfully",
  "data": {
    "items": [
      {
        "id": "7d9a4aeb-b8ec-49f4-8f1d-88c47555310c",
        "kind": "appointment_booked",
        "data": {
          "kind": "appointment_booked",
          "appointment_id": 1,
          "reference": "A-00001",
          "child_id": 1,
          "child_name": "يزن أحمد يوسف منصور",
          "starts_at": "2026-12-20T06:00:00+00:00",
          "reason": null
        },
        "read": false,
        "read_at": null,
        "created_at": "2026-12-19T06:00:00+00:00"
      }
    ],
    "unread_count": 1,
    "meta": { "current_page": 1, "last_page": 1, "total": 1 }
  },
  "meta": null, "errors": null, "reason": null
}
```

**أنواع `kind`:** التطبيق يبني نص الإشعار من `kind` ومن القيم الموجودة في `data`.

| `kind` | متى يصل |
|---|---|
| `consultation_request_accepted` / `consultation_request_rejected` | الرد على طلب الاستشارة (`data.note` ملاحظة المركز) |
| `appointment_booked` | حجز موعد، من ولي الأمر أو من المركز |
| `appointment_rescheduled` | تغيير الوقت |
| `appointment_cancelled` / `appointment_postponed` / `appointment_missed` | الإلغاء أو التأجيل أو عدم الحضور (`data.reason` السبب إن وُجد) |
| `appointment_reminder` | تذكير قبل الموعد بـ 24 ساعة |
| `consultation_completed` | انتهت الاستشارة ونتيجتها جاهزة (`data.appointment_id` لفتحها من البند 15، و`data.needs_assessment`) |
| `assessment_booked` / `assessment_rescheduled` | حُجز موعد تقييم Milestone أو تغيّر وقته (`data.assessment_id`، `data.starts_at`) |
| `assessment_cancelled` / `assessment_postponed` / `assessment_missed` | إلغاء أو تأجيل أو عدم حضور موعد التقييم (`data.reason` السبب إن وُجد) |
| `assessment_reminder` | تذكير قبل موعد التقييم بـ 24 ساعة |
| `assessment_result` | نتيجة التقييم جاهزة (`data.status`: `completed` أو `finished` أو `incomplete` لنتيجة جزئية). افتحها من البند 16 بـ `data.assessment_id` |
| `report_ready` | اعتمد المركز تقرير حالة جديدًا للطفل (`data.report_id`، `data.reference`، `data.child_id`، `data.child_name`). افتحه من البند 17 |
| `report_updated` | عدّل المركز تقريرًا أُرسل سابقًا واعتمده من جديد؛ النسخة الجديدة حلّت مكان القديمة (نفس الحقول) |
