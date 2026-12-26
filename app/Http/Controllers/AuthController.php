<?php


namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthController extends Controller
{
public function showLogin()
{
return view('auth.login');
}

public function showRegister()
{
return view('auth.register');
}

public function register(Request $request)
{
$role = $request->input('role', 'student');

if ($role === 'parent') {
$rawContact = trim((string) (
$request->input('parent_contact')
?? $request->input('email')
?? $request->input('phone')
?? ''
));
$studentRef = trim((string) ($request->input('student_identifier') ?? ''));

if ($rawContact === '' && $request->filled('name')) {
$slug = Str::slug($request->input('name'), '.');
$rawContact = ($slug !== '' ? $slug : 'parent') . '.' . Str::lower(Str::random(5)) . '@elmanassa.local';
}

$request->merge([
'parent_contact' => $rawContact,
]);

$validated = $request->validate([
'name' => ['required', 'string', 'max:255'],
'parent_contact' => ['required', 'string', 'max:190'],
'student_identifier' => ['nullable', 'string', 'max:190'],
'password' => ['nullable', 'string', 'min:6'],
'role' => ['required', 'in:student,teacher,parent'],
], [
'name.required' => 'الاسم الكامل مطلوب.',
'parent_contact.required' => 'رقم الهاتف أو البريد الإلكتروني مطلوب.',
'password.min' => 'كلمة المرور يجب ألا تقل عن 6 أحرف.',
'role.required' => 'يرجى اختيار نوع الحساب.',
'role.in' => 'نوع الحساب المختار غير صالح.',
]);

$isEmail = filter_var($rawContact, FILTER_VALIDATE_EMAIL) !== false;
$cleanPhone = preg_replace('/\D+/', '', $rawContact);

if ($isEmail) {
$generatedEmail = strtolower($rawContact);
} elseif ($cleanPhone !== '') {
$generatedEmail = 'parent_' . $cleanPhone . '@elmanassa.local';
} else {
$slug = Str::slug($rawContact, '');
$generatedEmail = ($slug !== '' ? $slug : 'parent' . Str::lower(Str::random(6))) . '@elmanassa.local';
}

if (User::where('email', $generatedEmail)->exists()) {
return back()
->withInput()
->withErrors(['parent_contact' => 'رقم الهاتف أو البريد الإلكتروني مسجل بالفعل لحساب آخر.']);
}

$payload = [
'name' => $validated['name'],
'email' => $generatedEmail,
'role' => 'parent',
];

if (Schema::hasColumn('users', 'password')) {
$rawPass = !empty($validated['password']) ? $validated['password'] : Str::random(20);
$payload['password'] = Hash::make($rawPass);
}

if (Schema::hasColumn('users', 'phone') && !$isEmail) {
$payload['phone'] = $rawContact;
}

if (Schema::hasColumn('users', 'is_active')) {
$payload['is_active'] = true;
}

if (Schema::hasColumn('users', 'approval_status')) {
$payload['approval_status'] = 'approved';
}

User::create($payload);

if ($studentRef !== '') {
$linkedStudent = User::query()
->where('role', 'student')
->where(function ($q) use ($studentRef) {
if (ctype_digit($studentRef)) {
$q->where('id', (int) $studentRef);
if (Schema::hasColumn('users', 'national_id')) {
$q->orWhere('national_id', $studentRef);
}
}
$q->orWhere('email', $studentRef)
->orWhere('name', 'like', '%' . $studentRef . '%');
if (Schema::hasColumn('users', 'phone')) {
$q->orWhere('phone', $studentRef);
}
})
->first();

if ($linkedStudent) {
$request->session()->put('parent_linked_student_id', $linkedStudent->id);
}
}

return redirect()
->route('register', ['role' => 'parent'])
->with('account_created', 'تم إنشاء حساب ولي الأمر بنجاح بدون رقم قومي! يمكنك الآن تسجيل الدخول.');
}

$validated = $request->validate([
'name' => ['required', 'string', 'max:255'],
'email' => ['required', 'email', 'max:255', 'unique:users,email'],
'password' => ['required', 'string', 'min:8', 'confirmed'],
'role' => ['required', 'in:student,teacher,parent'],
'educational_stage' => ['nullable', 'string', 'max:50'],
'national_id' => [
'required_if:role,student',
'nullable',
'string',
'regex:/^[0-9٠-٩۰-۹]{14}$/',
],
], [
'name.required' => 'الاسم الكامل مطلوب.',
'email.required' => 'البريد الإلكتروني مطلوب.',
'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
'email.unique' => 'هذا البريد الإلكتروني مسجل بالفعل.',
'password.required' => 'كلمة المرور مطلوبة.',
'password.min' => 'كلمة المرور يجب ألا تقل عن 8 أحرف.',
'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
'role.required' => 'يرجى اختيار نوع الحساب.',
'role.in' => 'نوع الحساب المختار غير صالح.',
'national_id.required_if' => 'الرقم القومي مطلوب للطالب.',
'national_id.regex' => 'الرقم القومي يجب أن يتكون من 14 رقمًا.',
]);

$isStudent = $validated['role'] === 'student';
$approvalStatus = $isStudent ? 'pending' : 'approved';

$payload = [
'name' => $validated['name'],
'email' => $validated['email'],
'password' => Hash::make($validated['password']),
'role' => $validated['role'],
];

$stageInput = trim((string) ($validated['educational_stage'] ?? ''));
if ($stageInput !== '' && Schema::hasColumn('users', 'educational_stage')) {
$payload['educational_stage'] = $this->normalizeStage($stageInput);
}

$nationalIdInput = trim((string) ($validated['national_id'] ?? ''));

$nationalIdInput = strtr($nationalIdInput, [
'٠' => '0', '١' => '1', '٢' => '2',
'٣' => '3', '٤' => '4', '٥' => '5',
'٦' => '6', '٧' => '7', '٨' => '8',
'٩' => '9',
'۰' => '0', '۱' => '1', '۲' => '2',
'۳' => '3', '۴' => '4', '۵' => '5',
'۶' => '6', '۷' => '7', '۸' => '8',
'۹' => '9',
]);

if ($nationalIdInput !== '' && Schema::hasColumn('users', 'national_id')) {
$payload['national_id'] = $nationalIdInput;
}

if (Schema::hasColumn('users', 'is_active')) {
$payload['is_active'] = true;
}

if (Schema::hasColumn('users', 'approval_status')) {
$payload['approval_status'] = $approvalStatus;
}

$user = User::create($payload);

if ($isStudent) {
if (!Schema::hasColumn('users', 'approval_status')) {
$statuses = session()->get('student_approval_statuses', []);
$statuses[(string) $user->id] = 'pending';
session()->put('student_approval_statuses', $statuses);
}

$this->notifyTeachersAboutPendingStudent($user);

return redirect()
->route('register', ['role' => $validated['role']])
->with('account_created', 'تم إنشاء حساب الطالب بنجاح وهو الآن بانتظار موافقة المعلم قبل تفعيل الدخول.');
}

return redirect()
->route('register', ['role' => $validated['role']])
->with('account_created', 'تم عمل الحساب بالفعل! يمكنك الآن تسجيل الدخول.');
}

public function login(Request $request)
{
$selectedRole = $request->input('role');
$childNationalId = trim((string) ($request->input('child_national_id') ?? ''));

if ($selectedRole === 'parent' && $childNationalId !== '') {
return app(ParentPortalController::class)->loginByNationalId($request);
}

$parentContact = trim((string) ($request->input('parent_contact') ?? ''));
$studentIdentifier = trim((string) ($request->input('student_identifier') ?? ''));

if ($selectedRole === 'parent' && ($parentContact !== '' || $studentIdentifier !== '')) {
$request->validate([
'parent_contact' => ['required', 'string', 'max:190'],
'student_identifier' => ['nullable', 'string', 'max:190'],
], [
'parent_contact.required' => 'يرجى إدخال رقم الهاتف أو البريد الإلكتروني أو اسم ولي الأمر.',
]);

$cleanPhone = preg_replace('/\D+/', '', $parentContact);
$candidateEmail = filter_var($parentContact, FILTER_VALIDATE_EMAIL)
? strtolower($parentContact)
: ($cleanPhone !== ''
? ('parent_' . $cleanPhone . '@elmanassa.local')
: ('parent_' . (Str::slug($parentContact, '_') ?: Str::lower(Str::random(6))) . '@elmanassa.local'));

$parentUser = User::query()
->where('role', 'parent')
->where(function ($q) use ($parentContact, $candidateEmail) {
$q->where('email', $candidateEmail)
->orWhere('email', strtolower($parentContact))
->orWhere('name', $parentContact);
if (Schema::hasColumn('users', 'phone')) {
$q->orWhere('phone', $parentContact);
}
})
->first();

if (!$parentUser) {
$createData = [
'name' => $parentContact,
'email' => $candidateEmail,
'password' => Hash::make(Str::random(20)),
'role' => 'parent',
];

if (Schema::hasColumn('users', 'phone') && filter_var($parentContact, FILTER_VALIDATE_EMAIL) === false) {
$createData['phone'] = $parentContact;
}
if (Schema::hasColumn('users', 'is_active')) {
$createData['is_active'] = true;
}
if (Schema::hasColumn('users', 'approval_status')) {
$createData['approval_status'] = 'approved';
}

$parentUser = User::create($createData);
}

if (isset($parentUser->is_active) && !$parentUser->is_active) {
return back()
->withInput($request->only('parent_contact', 'student_identifier', 'role'))
->withErrors(['parent_contact' => 'هذا الحساب غير مفعل حالياً.']);
}

$linkedStudent = null;
if ($studentIdentifier !== '') {
$linkedStudent = User::query()
->where('role', 'student')
->where(function ($q) use ($studentIdentifier) {
if (ctype_digit($studentIdentifier)) {
$q->where('id', (int) $studentIdentifier);
if (Schema::hasColumn('users', 'national_id')) {
$q->orWhere('national_id', $studentIdentifier);
}
}
$q->orWhere('email', $studentIdentifier)
->orWhere('name', 'like', '%' . $studentIdentifier . '%');
if (Schema::hasColumn('users', 'phone')) {
$q->orWhere('phone', $studentIdentifier);
}
})
->first();

if ($linkedStudent) {
$request->session()->put('parent_linked_student_id', $linkedStudent->id);
}
}

$request->session()->put('parent_contact_used', $parentContact);

Auth::login($parentUser, $request->boolean('remember'));
$request->session()->regenerate();

return redirect()->route('parent.dashboard', $linkedStudent ? ['child_id' => $linkedStudent->id] : []);
}

$credentials = $request->validate([
'email' => ['required', 'string', 'max:255'],
'password' => ['required', 'string'],
'role' => ['nullable', 'in:student,teacher,parent'],
'educational_stage' => ['nullable', 'string', 'max:50'],
'stage' => ['nullable', 'string', 'max:50'],
], [
'email.required' => 'اسم المستخدم أو البريد الإلكتروني مطلوب.',
'password.required' => 'كلمة المرور مطلوبة.',
]);

$loginInput = trim($credentials['email']);
$loginField = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';

if (!Auth::attempt([
$loginField => $loginInput,
'password' => $credentials['password'],
], $request->boolean('remember'))) {
return back()
->withInput($request->only('email', 'role', 'educational_stage', 'stage'))
->withErrors(['email' => 'بيانات الدخول غير صحيحة.']);
}

$request->session()->regenerate();

/** @var User $user */
$user = User::query()->whereKey(Auth::id())->first() ?? Auth::user();

if (!empty($credentials['role']) && ($user->role ?? null) !== $credentials['role']) {
Auth::logout();
$request->session()->invalidate();
$request->session()->regenerateToken();

$roleLabels = [
'student' => 'طالب',
'teacher' => 'مدرس',
'parent' => 'ولي أمر',
];
$selectedLabel = $roleLabels[$credentials['role']] ?? $credentials['role'];

return back()
->withInput($request->only('email', 'role', 'educational_stage', 'stage'))
->withErrors(['email' => "هذا الحساب غير مسجل كـ ({$selectedLabel}). يرجى اختيار نوع الحساب الصحيح."]);
}

if (isset($user->is_active) && !$user->is_active) {
Auth::logout();
$request->session()->invalidate();
$request->session()->regenerateToken();

return back()
->withInput($request->only('email', 'role', 'educational_stage', 'stage'))
->withErrors(['email' => 'هذا الحساب غير مفعل حالياً.']);
}

$loginStageRaw = trim((string) (
$credentials['educational_stage']
?? $credentials['stage']
?? $request->input('educational_stage')
?? $request->input('stage')
?? ''
));

if (($user->role ?? null) === 'student') {
$approvalStatus = $this->resolveStudentApprovalStatus($user);

if ($approvalStatus === 'pending') {
Auth::logout();
$request->session()->invalidate();
$request->session()->regenerateToken();

return back()
->withInput($request->only('email', 'role', 'educational_stage', 'stage'))
->withErrors(['email' => 'حسابك قيد المراجعة وبانتظار موافقة المعلم قبل السماح بالدخول.']);
}

if ($approvalStatus === 'rejected') {
Auth::logout();
$request->session()->invalidate();
$request->session()->regenerateToken();

return back()
->withInput($request->only('email', 'role', 'educational_stage', 'stage'))
->withErrors(['email' => 'تم رفض طلب تفعيل هذا الحساب بواسطة المعلم.']);
}

$dbStageRaw = DB::table('users')
->where('id', $user->id)
->value('educational_stage');

$actualStage = $this->normalizeStage((string) ($dbStageRaw ?? $user->educational_stage ?? ''));
$selectedStage = $this->normalizeStage($loginStageRaw);

if ($selectedStage !== '' && $actualStage !== '' && $selectedStage !== $actualStage) {
Auth::logout();
$request->session()->invalidate();
$request->session()->regenerateToken();

$actualLabel = $this->formatStageLabel($actualStage);
$selectedLabel = $this->formatStageLabel($selectedStage);

return back()
->withInput($request->only('email', 'role', 'educational_stage', 'stage'))
->withErrors([
'educational_stage' => "غير مسموح بالدخول على ({$selectedLabel})؛ مرحلتك الدراسية المسجلة هي ({$actualLabel}).",
]);
}

if ($actualStage !== '' && $selectedStage === '') {
Auth::logout();
$request->session()->invalidate();
$request->session()->regenerateToken();

$actualLabel = $this->formatStageLabel($actualStage);

return back()
->withInput($request->only('email', 'role', 'educational_stage', 'stage'))
->withErrors([
'educational_stage' => "يرجى اختيار مرحلتك الدراسية الصحيحة ({$actualLabel}) لتسجيل الدخول.",
]);
}

$request->session()->put('selected_educational_stage', $actualStage !== '' ? $actualStage : $selectedStage);
} elseif ($loginStageRaw !== '') {
$request->session()->put('selected_educational_stage', $loginStageRaw);
if (($user->role ?? null) === 'teacher') {
$request->session()->put('teacher_active_stage', $loginStageRaw);
}
}

return $this->redirectByRole($user->role);
}

public function logout(Request $request)
{
Auth::logout();
$request->session()->invalidate();
$request->session()->regenerateToken();

return redirect()->route('login');
}

protected function normalizeStage(?string $stage): string
{
$clean = strtolower(trim((string) $stage));
if ($clean === '') {
return '';
}

$compact = str_replace(['-', ' ', '_'], '', $clean);

return match ($compact) {
'prep1', '1prep', 'firstprep', 'الأولالإعدادي', 'اولإعدادي', 'اولواعدادي', 'أولإعدادي' => 'prep_1',
'prep2', '2prep', 'secondprep', 'الثانيالإعدادي', 'تانيإعدادي', 'تانيواعدادي', 'ثانيإعدادي' => 'prep_2',
'prep3', '3prep', 'thirdprep', 'الثالثالإعدادي', 'تالتإعدادي', 'تالتواعدادي', 'ثالثإعدادي' => 'prep_3',
'sec1', '1sec', 'firstsec', 'الأولالثانوي', 'اولثانوي', 'اولوثانوي', 'أولثانوي' => 'sec_1',
'sec2', '2sec', 'secondsec', 'الثانيالثانوي', 'تانىثانوي', 'تانيثانوي', 'تانيوثانوي', 'ثانيثانوي' => 'sec_2',
'sec3', '3sec', 'thirdsec', 'الثالثالثانوي', 'تالتثانوي', 'تالتوثانوي', 'ثالثثانوي' => 'sec_3',
default => $clean,
};
}

protected function formatStageLabel(?string $stage): string
{
$clean = trim((string) $stage);
if ($clean === '') {
return 'غير محدد';
}

return match (strtolower($clean)) {
'prep_1', '1_prep', 'first_prep', 'الأول الإعدادي', 'اول اعدادي', 'أول إعدادي' => 'الأول الإعدادي',
'prep_2', '2_prep', 'second_prep', 'الثاني الإعدادي', 'تاني اعدادي', 'ثاني إعدادي' => 'الثاني الإعدادي',
'prep_3', '3_prep', 'third_prep', 'الثالث الإعدادي', 'تالت اعدادي', 'ثالث إعدادي' => 'الثالث الإعدادي',
'sec_1', '1_sec', 'first_sec', 'الأول الثانوي', 'اول ثانوي', 'أول ثانوي' => 'الأول الثانوي',
'sec_2', '2_sec', 'second_sec', 'الثاني الثانوي', 'تاني ثانوي', 'ثاني ثانوي' => 'الثاني الثانوي',
'sec_3', '3_sec', 'third_sec', 'الثالث الثانوي', 'تالت ثانوي', 'ثالث ثانوي' => 'الثالث الثانوي',
default => $clean,
};
}

protected function resolveStudentApprovalStatus(User $user): string
{
if (Schema::hasColumn('users', 'approval_status') && !empty($user->approval_status)) {
return strtolower(trim((string) $user->approval_status));
}

$sessionStatuses = session()->get('student_approval_statuses', []);
return strtolower(trim((string) ($sessionStatuses[(string) $user->id] ?? 'approved')));
}

protected function notifyTeachersAboutPendingStudent(User $student): void
{
if (!Schema::hasTable('users')) {
return;
}

$teacherIds = User::where('role', 'teacher')->pluck('id');

foreach ($teacherIds as $teacherId) {
if (Schema::hasTable('platform_notifications')) {
DB::table('platform_notifications')->insert([
'user_id' => (int) $teacherId,
'title' => 'طلب حساب طالب جديد',
'message' => 'سجّل الطالب ' . $student->name . ' (' . $student->email . ') حساباً جديداً وبانتظار القبول أو الرفض.',
'type' => 'student_approval',
'read_at' => null,
'created_at' => now(),
'updated_at' => now(),
]);
} else {
$list = session()->get("hub_notifications_{$teacherId}", []);
array_unshift($list, [
'id' => 'notif-' . uniqid(),
'title' => 'طلب حساب طالب جديد',
'message' => 'سجّل الطالب ' . $student->name . ' (' . $student->email . ') حساباً جديداً وبانتظار القبول أو الرفض.',
'type' => 'student_approval',
'read_at' => null,
'created_at' => now()->format('Y-m-d H:i'),
]);
session()->put("hub_notifications_{$teacherId}", array_slice($list, 0, 30));
}
}
}

protected function redirectByRole(?string $role)
{
return match ($role) {
'teacher' => redirect()->route('teacher.dashboard'),
'parent' => redirect()->route('parent.dashboard'),
default => redirect()->route('student.dashboard'),
};
}
}