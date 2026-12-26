<form method="POST" action="{{ route('parent.login.submit') }}" class="space-y-4">
    @csrf

    <div>
        <label class="block text-sm font-bold mb-1">رقم هاتف ولي الأمر أو البريد الإلكتروني</label>
        <input
            type="text"
            name="parent_contact"
            value="{{ old('parent_contact') }}"
            placeholder="مثال: 010xxxxxxxx أو parent@example.com"
            class="form-control"
            required
        >
    </div>

    <div>
        <label class="block text-sm font-bold mb-1">كود الطالب أو رقم هاتف الطالب</label>
        <input
            type="text"
            name="student_identifier"
            value="{{ old('student_identifier') }}"
            placeholder="أدخل كود الطالب أو رقم هاتفه لربط الحساب"
            class="form-control"
            required
        >
    </div>

    <button type="submit" class="btn-primary w-full">
        دخول سريع لمتابعة الطالب
    </button>
</form>