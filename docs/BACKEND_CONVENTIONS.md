# طريقة العمل في الباك اند (Teflora)

كل وحدة (Module) في المشروع تمشي على هذا النمط بلا استثناء.
الأسلوب مأخوذ من مشروع Q-Zone (الـ API، والرد، والصلاحيات، والتسمية)، مع قاعدة إضافية خاصة بـ Teflora: **كل المنطق في الـ Service**.
الوحدة المرجعية الجاهزة هي **التخصصات (Specializations)**، فانسخ شكلها لأي وحدة جديدة.

## 1. الطبقات ومسؤولية كل طبقة

```
Route (+ permission) ─► FormRequest ─► Controller ─► Service ─► Model
                                                        │
Response ◄── ApiResponse ◄── Resource ◄─────────────────┘
```

| الطبقة | المكان | مسؤوليتها | ممنوع فيها |
|---|---|---|---|
| Route | `routes/api.php` | الرابط والصلاحية: `->middleware('permission:x.index')` | أي منطق |
| FormRequest | `app/Http/Requests/{Area}/{Module}/` | التحقق من المدخلات | الاستعلامات |
| Controller | `app/Http/Controllers/Api/{Area}/` | يستقبل، يستدعي الـ Service، يرجع `ApiResponse` | **أي منطق أو استعلام** |
| **Service** | `app/Services/` | **كل المنطق**: الاستعلامات، القواعد، المعاملات، الإشعارات، الموافقات | إرجاع JSON |
| Exception | `app/Exceptions/{Module}Exception.php` | أسباب الرفض بـ named constructors | — |
| Model | `app/Models/` | الأعمدة، الـ casts، العلاقات، الـ scopes | المنطق |
| Resource | `app/Http/Resources/` | شكل البيانات الخارجة | الاستعلامات |

**القاعدة الذهبية:** إذا كتبت `where` أو `if` تخص العمل داخل Controller، فمكانها الـ Service.

```php
public function store(CreateSpecializationRequest $request): JsonResponse
{
    return ApiResponse::created(new SpecializationResource($this->service->create($request->validated())));
}
```

## 2. الـ API: RESTful بدون إصدار

```
/api/{resource}[/{id}][/{action}]
```

لا يوجد `v1` ولا `v2`. كل المسارات في ملف واحد `routes/api.php`، مقسّمة إلى أقسام بهذا الترتيب:

| القسم | البادئة | لمن | الحماية |
|---|---|---|---|
| Public | `/api/...` | زوار الموقع | بدون |
| Auth | `/api/auth/...` | تسجيل الدخول والخروج، `me` | `login` مفتوح، والباقي `auth:sanctum` + `active` |
| Auth (بوابة الأهل) | `/api/auth/parent/...` | تسجيل ولي الأمر ودخوله وخروجه | `register` و`login` مفتوحان، و`logout`: `auth:sanctum` + `active` + `user.type:parent` |
| Me | `/api/me/...` | بيانات المستخدم المسجّل نفسه (بوابة الأهل: `/api/me/children`) | `auth:sanctum` + `active` |
| Admin | `/api/admin/...` | لوحة الإدارة | `auth:sanctum` + `active` + `user.type:admin,employee` + صلاحية لكل مسار |

الـ middleware `active` يوقف أي توكن فورًا إذا صار الحساب `inactive` أو `suspended` (`reason: account_inactive`).

### شكل المسارات

مسارات صريحة، ولكل مسار صلاحيته الخاصة، كما في Q-Zone:

```php
// Specializations
Route::get('/specializations/options', [SpecializationController::class, 'options']);
Route::get('/specializations', [SpecializationController::class, 'index'])->middleware('permission:specializations.index');
Route::post('/specializations', [SpecializationController::class, 'store'])->middleware('permission:specializations.create');
Route::get('/specializations/{specialization}', [SpecializationController::class, 'show'])->whereNumber('specialization')->middleware('permission:specializations.show');
Route::patch('/specializations/{specialization}', [SpecializationController::class, 'update'])->whereNumber('specialization')->middleware('permission:specializations.update');
Route::delete('/specializations/{specialization}', [SpecializationController::class, 'destroy'])->whereNumber('specialization')->middleware('permission:specializations.delete');
```

| العملية | الطريقة والرابط | الصلاحية |
|---|---|---|
| قائمة | `GET /api/admin/bookings` | `bookings.index` |
| إضافة | `POST /api/admin/bookings` | `bookings.create` |
| تفاصيل | `GET /api/admin/bookings/{booking}` | `bookings.show` |
| تعديل | `PATCH /api/admin/bookings/{booking}` | `bookings.update` |
| حذف | `DELETE /api/admin/bookings/{booking}` | `bookings.delete` |
| إجراء على عنصر | `POST /api/admin/bookings/{booking}/cancel` | `bookings.cancel` |
| عنصر تابع | `GET /api/admin/children/{child}/assessments` | `children.show` |
| قائمة منسدلة | `GET /api/admin/bookings/options` | بدون، أو `.index` |

القواعد:
- **الأسماء:** جمع، بحروف صغيرة مع شرطة: `required-assessments`، `availability-slots`.
- **التعديل:** `PATCH` دائمًا.
- **المعرّفات:** `whereNumber(...)` على كل `{id}`.
- **المسارات الثابتة** مثل `/options` و`/pending` تُعرَّف **قبل** المسار الذي فيه `{id}`.
- **التعليقات:** كل وحدة يسبقها سطر تعليق باسمها.

## 3. الصلاحيات

- مبنية على `spatie/laravel-permission`، وأسماؤها `{resource}.{action}`.
- القائمة الوحيدة للصلاحيات هي `app/Support/PermissionRegistry.php` (`MODULES`). منها يُنشئها `RolePermissionSeeder`، ومنها تُعرض مجمّعة في `GET /api/admin/permissions`.
- الدور `super_admin` (`is_system`) يأخذ كل الصلاحيات تلقائيًا، ولا يُعدَّل ولا يُحذف. باقي الأدوار تُدار من لوحة التحكم.
- **قيود الأمان:**
  - لا أحد يمنح صلاحية لا يملكها.
  - مدير النظام وحده يمنح دور `super_admin`، ويعدّل أو يحذف مدير نظام.
  - لا يمكن حذف دور مرتبط بمستخدمين.
- **أول حساب:** حسابات الإدارة تُنشأ فقط من حساب إداري مسجّل دخوله، لذلك يُنشأ أول مدير نظام من الطرفية:
  ```bash
  php artisan app:create-super-admin
  ```
- الـ FormRequest يرجع `authorize(): true`، لأن الصلاحية فُحصت في المسار.

## 4. الرد الموحّد (ApiResponse)

نفس مفاتيح Q-Zone، لكن **المفاتيح الستة موجودة دائمًا**، وقيمة غير المستخدم منها `null`:

```json
{
  "success": true,
  "message": "تمت العملية بنجاح",
  "data": {},
  "meta": null,
  "errors": null,
  "reason": null
}
```

| المفتاح | النجاح | الفشل |
|---|---|---|
| `success` | `true` | `false` |
| `message` | رسالة مترجمة حسب لغة الطلب | رسالة مترجمة |
| `data` | `{}` عنصر، أو `[]` قائمة، أو `null` | `null`، أو تفاصيل الرفض |
| `meta` | للقوائم المقسّمة فقط: `current_page, per_page, total, last_page, from, to` | `null` |
| `errors` | `null` | أخطاء الحقول `{"field": ["..."]}` |
| `reason` | `null` | سبب ثابت تعتمد عليه الواجهة |

```php
ApiResponse::paginated($paginator, null, XResource::class);   // قائمة مقسّمة → data: [], meta: {...}
ApiResponse::success(XResource::collection($items));          // قائمة كاملة → data: [], meta: null
ApiResponse::success(new XResource($model));                  // عنصر مفرد   → data: {}
ApiResponse::created(new XResource($model));                  // 201
ApiResponse::updated(new XResource($model));                  // 200 + "تم التعديل بنجاح"
ApiResponse::deleted();                                       // 200 + data: null
```

### أسباب الفشل (`reason`)

تتحول تلقائيًا في `bootstrap/app.php`، فلا ترجع خطأ بيدك:

| الحالة | HTTP | `reason` |
|---|---|---|
| أخطاء التحقق | 422 | `validation_failed` (والتفاصيل في `errors`) |
| غير مسجل دخول | 401 | `unauthenticated` |
| بلا صلاحية | 403 | `forbidden` |
| غير موجود | 404 | `not_found` |
| طريقة طلب خاطئة | 405 | `method_not_allowed` |
| طلبات كثيرة | 429 | `too_many_requests` |
| خطأ غير متوقع | 500 | `server_error` (التفاصيل تظهر فقط عند `APP_DEBUG=true`) |
| قاعدة عمل | 409 أو 422… | سبب خاص بالوحدة، مثل `in_use` أو `slot_unavailable` |

### أخطاء قواعد العمل (أسلوب Q-Zone)

لكل وحدة كلاس Exception يرث `ApiException`، وفيه دالة لكل سبب رفض:

```php
class BookingException extends ApiException
{
    public static function slotUnavailable(): self
    {
        return new self(__('messages.bookings.slot_unavailable'), 'slot_unavailable', 409);
    }
}

// داخل الـ Service:
throw BookingException::slotUnavailable();
```

- **التفاصيل:** إن احتاجت الواجهة معلومات إضافية، تمرّر كمصفوفة رابعة وتظهر في `data`. مثال: حذف دور مرتبط بمستخدمين يرجع `reason: in_use` و`data.users_count` (`RoleException::inUse()`).
- **الرسائل:** في `lang/{ar,en}/messages.php` داخل مصفوفة باسم الوحدة.

## 5. القوائم: `{X}IndexRequest`

نفس معاملات Q-Zone لكل وحدة:

```
GET /api/admin/specializations?search=نطق&is_active=1&page=1&per_page=10
```

| المعامل | القيمة |
|---|---|
| `page` | رقم الصفحة |
| `per_page` | الافتراضي 10، والحد الأعلى 100 |
| `search` | بحث نصي (يعمل على حقول الترجمة أيضًا)، إن احتاجته الوحدة |
| فلاتر بالاسم | `is_active=1`، `status=pending`، `type=admin`… |

- **لا يوجد `sort_by` ولا `sort_direction`.** ترتيب كل وحدة ثابت في الـ Service (`$orderBy` و`$orderDirection`).
- **فلاتر كل وحدة تُتفق قبل بنائها.** لا يُضاف فلتر لم يُطلب.
- الـ IndexRequest يتحقق من المعاملات، والـ `BaseService` يطبقها. المعامل الخاطئ يرجع `validation_failed`.

## 6. الـ Service

كل Service يرث `BaseService`، فيحصل جاهزًا على: `paginate`، `all`، `find`، `show`، `create`، `update`، `delete`. الكتابة كلها داخل `DB::transaction`.

```php
class SpecializationService extends BaseService
{
    protected string $model = Specialization::class;
    protected array $with = [];                     // علاقات تُحمَّل دائمًا
    protected array $searchable = ['code', 'name'];
    protected array $filterable = ['is_active'];    // أو ['status' => 'bookings.status']
    protected string $orderBy = 'code';               // ترتيب ثابت للقائمة
    protected string $orderDirection = 'asc';

    protected function beforeCreate(array $data): array { ... }
    protected function beforeDelete(Model $m): void { /* throw XException::... لمنع الحذف */ }
}
```

- **العمليات الخاصة** (`submit`، `approve`، `assign`) دوال عامة في الـ Service نفسه.
- **Service يستدعي Service آخر** عبر الـ constructor injection.
- **الـ Service لا يعرف شيئًا عن HTTP.**

## 7. الترجمة واللغة

- لغة الطلب من `Accept-Language` (`ar` أو `en`). **الافتراضية `en`** إذا لم تُرسل اللغة أو كانت غير مدعومة.
- الحقول المترجمة: `use HasTranslations` و`public array $translatable = ['name'];`.
- المدخلات `{"name": {"ar": "...", "en": "..."}}`، والمخرجات عبر `BaseResource::translated('name')`:
  ```json
  "name": "النطق واللغة",
  "name_translations": { "ar": "النطق واللغة", "en": "Speech" }
  ```

## 8. ملفات وحدة جديدة

مثال: وحدة `Room`.

```
app/Models/Room.php
app/Services/RoomService.php
app/Exceptions/RoomException.php                      (إن كان لها قواعد رفض)
app/Http/Controllers/Api/Admin/RoomController.php
app/Http/Requests/Admin/Room/RoomIndexRequest.php
app/Http/Requests/Admin/Room/CreateRoomRequest.php
app/Http/Requests/Admin/Room/UpdateRoomRequest.php
app/Http/Resources/RoomResource.php
database/factories/RoomFactory.php
app/Support/PermissionRegistry.php                    (+ 'rooms' في MODULES)
routes/api.php                                        (+ المسارات تحت // Rooms)
lang/{ar,en}/messages.php                             (+ 'rooms' => [...])
tests/Feature/RoomManagementTest.php
```

## 9. قائمة التحقق قبل اعتبار الوحدة جاهزة

- [ ] الرابط بدون إصدار، وكل مسار عليه `permission:{resource}.{action}` و`whereNumber`.
- [ ] الـ Controller بلا منطق، وكل المنطق في الـ Service.
- [ ] `IndexRequest` و`Create` و`Update` موجودة.
- [ ] كل رد يمر عبر `ApiResponse`، وكل عنصر عبر Resource.
- [ ] أسباب الرفض في `{Module}Exception`، ورسائلها في ملفي اللغة.
- [ ] الفلاتر متفق عليها قبل البناء، ولا يوجد ترتيب من الرابط.
- [ ] الصلاحيات مضافة في `PermissionRegistry`.
- [ ] مواصفات Postman لكل مسار (الطريقة، الرابط، Headers، Params، نوع الـ Body، ومثال).
- [ ] Feature test للنجاح والتحقق والصلاحية والحالات الخاصة.
- [ ] `vendor/bin/pint` و`php artisan test` يمران بنجاح.
