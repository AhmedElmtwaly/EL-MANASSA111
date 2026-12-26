
public function upsertMonthlyTuition(Request $request)
{
    $validated = $request->validate([
        'parent_contact' => ['nullable', 'string', 'max:190'],
        'parent_national_id' => ['nullable', 'string', 'max:30'],
        'student_id' => ['nullable', 'integer'],
        'month_label' => ['required', 'string', 'max:80'],
        'amount' => ['required', 'string', 'max:40'],
        'status' => ['required', 'in:paid,unpaid,pending'],
        'notes' => ['nullable', 'string', 'max:500'],
    ]);

    if (!Schema::hasTable('monthly_tuition_records')) {
        return back()->withErrors([
            'month_label' => 'جدول تقارير المصاريف الشهرية غير موجود؛ نفّذ أمر الهجرة أولاً.',
        ]);
    }

    $amount = $this->normalizeTuitionAmount($validated['amount']);

    if ($amount <= 0) {
        return back()->withErrors([
            'amount' => 'قيمة المصروفات غير صحيحة.',
        ]);
    }

    $contact = trim(
        (string) ($validated['parent_contact'] ?? $validated['parent_national_id'] ?? '')
    );

    $parentUser = $this->findParentByContact($contact);

    $student = !empty($validated['student_id'])
        ? User::where('role', 'student')->find((int) $validated['student_id'])
        : User::where('role', 'student')->first();

    $normalizedLabel = mb_strtolower(trim($validated['month_label']));
    $slug = Str::slug($validated['month_label'], '-');

    $monthKey = ($slug !== '' ? $slug . '-' : '')
        . substr(md5($normalizedLabel), 0, 8);

    $isPaid = $validated['status'] === 'paid';

    $notes = $validated['notes']
        ?? ($isPaid ? 'تم السداد' : 'لم يتم دفع مصاريف هذا الشهر بعد');

    $match = ['month_key' => $monthKey];

    if (Schema::hasColumn('monthly_tuition_records', 'student_id') && $student) {
        $match['student_id'] = $student->id;
    }

    $existing = DB::table('monthly_tuition_records')
        ->where($match)
        ->first();

    $values = [
        'month_label' => $validated['month_label'],
        'amount' => $amount,
        'status' => $validated['status'],
        'paid_at' => $isPaid ? now() : null,
        'notes' => $notes,
        'updated_at' => now(),
        'created_at' => $existing->created_at ?? now(),
    ];

    if (Schema::hasColumn('monthly_tuition_records', 'student_id')) {
        $values['student_id'] = $student?->id;
    }

    if (Schema::hasColumn('monthly_tuition_records', 'parent_national_id')) {
        $values['parent_national_id'] = $existing->parent_national_id
            ?? ($contact !== '' ? $contact : ('sid-' . ($student?->id ?? 0)));
    }

    DB::table('monthly_tuition_records')->updateOrInsert($match, $values);

    if (!$isPaid && $parentUser && Schema::hasTable('platform_notifications')) {
        DB::table('platform_notifications')->insert([
            'user_id' => $parentUser->id,
            'title' => 'إشعار مصاريف شهر غير مدفوع: ' . $validated['month_label'],
            'message' => 'لم يتم تسجيل سداد مصاريف شهر ('
                . $validated['month_label']
                . ') بقيمة '
                . number_format($amount, 2)
                . ' ج.م.',
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    return back()->with(
        'success',
        'تم تحديث حالة دفع مصاريف الشهر بنجاح.'
    );
}

private function normalizeTuitionAmount($amount): float
{
    $amount = trim((string) $amount);

    $amount = strtr($amount, [
        '٠' => '0',
        '١' => '1',
        '٢' => '2',
        '٣' => '3',
        '٤' => '4',
        '٥' => '5',
        '٦' => '6',
        '٧' => '7',
        '٨' => '8',
        '٩' => '9',
    ]);

    $amount = preg_replace('/[^\d.]/u', '', $amount);

    return is_numeric($amount)
        ? round((float) $amount, 2)
        : 0;
}
