@extends('layouts.app')

@section('title', 'واجباتي وتسليماتي - El Manassa')

@section('content')
@php
    $assignmentsList = collect($assignments ?? []);
    $submissionsList = collect($submissions ?? []);
    $submittedByAssignment = $submissionsList->keyBy(fn ($s) => (string) data_get($s, 'assignment_id'));
    $improvementTasksList = collect($improvementTasks ?? []);
    $improvementSubmissionsMap = $improvementSubmissions ?? [];
@endphp

<div class="page-header">
    <div>
        <h1 class="page-heading">واجباتي وتسليماتي (PDF)</h1>
        <p class="page-sub">استعراض التاسكات المطلوبة وتسليم الحل كملف PDF — التسليم يسجل حضورك تلقائياً.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn-outline">العودة للرئيسية</a>
</div>

<div class="panel">
    <div class="panel-title">تسليم التاسكات والواجبات (ملف PDF فقط)</div>
    @if ($assignmentsList->isEmpty())
        <div class="item-card">
            <div class="item-title">تسليم تاسك دراسي (PDF)</div>
            <p class="item-desc">اختر ملف الـ PDF الخاص بحلك ثم اضغط على زر التسليم.</p>
            <form method="POST" action="{{ route('student.assignments.submitPdf', ['assignment' => 1]) }}" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                @csrf
                <input type="file" name="pdf_file" accept=".pdf,application/pdf" class="form-control" style="max-width:320px;" required>
                <input type="text" name="notes" placeholder="ملاحظة (اختياري)" class="form-control" style="max-width:260px;">
                <button type="submit" class="btn-primary">تسليم ملف PDF</button>
            </form>
        </div>
    @else
        <div class="cards-grid">
            @foreach ($assignmentsList as $assignment)
                @php
                    $assignmentId = data_get($assignment, 'id', 1);
                    $assignmentTitle = data_get($assignment, 'title', 'تاسك #' . $assignmentId);
                    $assignmentDesc = data_get($assignment, 'description', 'ارفع ملف الحل بصيغة PDF.');
                    $dueDate = data_get($assignment, 'due_date');
                    $prevSub = $submittedByAssignment->get((string) $assignmentId);
                @endphp
                <div class="item-card">
                    <div>
                        <div class="item-title">{{ $assignmentTitle }}</div>
                        @if (!empty($dueDate))
                            <div class="item-meta" style="margin-top:4px;">آخر موعد: {{ \Illuminate\Support\Carbon::parse($dueDate)->format('Y-m-d') }}</div>
                        @endif
                        <p class="item-desc" style="margin-top:6px;">{{ $assignmentDesc }}</p>
                        @if ($prevSub)
                            <div class="item-meta" style="margin-top:6px;color:#166534;font-weight:700;">
                                تم التسليم مسبقاً —
                                <a href="{{ route('submissions.pdf', $prevSub->id) }}" target="_blank">عرض PDF</a>
                            </div>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('student.assignments.submitPdf', ['assignment' => $assignmentId]) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:8px;">
                        @csrf
                        <input type="file" name="pdf_file" accept=".pdf,application/pdf" class="form-control" required>
                        <input type="text" name="notes" placeholder="ملاحظة (اختياري)" class="form-control">
                        <button type="submit" class="btn-primary">{{ $prevSub ? 'إعادة تسليم PDF' : 'تسليم ملف PDF' }}</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>

<div class="panel">
    <div class="panel-title">تسكات تحسين المستوى في الدورة التعليمية</div>
    @if ($improvementTasksList->isEmpty())
        <p class="page-sub">لا توجد تاسكات تحسين متاحة حالياً.</p>
    @else
        <div class="two-col">
            @foreach ($improvementTasksList as $task)
                @php
                    $taskId = data_get($task, 'id');
                    $doneTask = $taskId !== null ? data_get($improvementSubmissionsMap, $taskId) : null;
                @endphp
                <div class="item-card">
                    <div>
                        <div class="item-title">{{ data_get($task, 'title', '-') }}</div>
                        <p class="item-desc" style="margin-top:6px;">{{ data_get($task, 'target_area', '') }}</p>
                        @if (data_get($task, 'benefit') !== null && data_get($task, 'benefit') !== '')
                            <div class="item-meta" style="margin-top:4px;color:#133E71;">{{ data_get($task, 'benefit') }}</div>
                        @endif
                    </div>
                    @if ($doneTask)
                        <div class="item-meta" style="color:#166534;font-weight:700;">
                            مرفوع: {{ data_get($doneTask, 'file_name', '-') }} ({{ data_get($doneTask, 'submitted_at', '') }})
                        </div>
                    @endif
                    @if ($taskId !== null && $taskId !== '')
                        <form method="POST" action="{{ route('student.improvement.submitPdf', ['taskId' => $taskId]) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:8px;">
                            @csrf
                            <input type="file" name="improvement_pdf" accept=".pdf,application/pdf" class="form-control" required>
                            <button type="submit" class="btn-outline">تسليم تاسك التحسين (PDF)</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection