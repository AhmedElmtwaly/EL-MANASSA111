@extends('layouts.app')

@section('title', 'سجلي الأكاديمي والحضور - El Manassa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-heading">سجلي الأكاديمي والحضور والغياب</h1>
        <p class="page-sub">
            جميع التقييمات منذ بداية الدراسة مع توضيح التبعية والدرجة والتقدير، وسجل الحضور والغياب.
            @if (!empty($studentStageLabel) && $studentStageLabel !== 'غير محدد')
                — <strong>المرحلة: {{ $studentStageLabel }}</strong>
            @endif
        </p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn-outline">العودة للرئيسية</a>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">متوسط الدرجات والتقدير</div>
        <div class="stat-value">{{ $avgPercent ?? 0 }}%</div>
        <div class="stat-note">التقدير العام: <strong>{{ $overallRating ?? 'لا يوجد تقييم بعد' }}</strong></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">الحضور والغياب</div>
        <div class="stat-value">{{ $presentCount ?? 0 }} حضور / {{ $absentCount ?? 0 }} غياب</div>
        <div class="stat-note">من إجمالي {{ $attendanceRecords->count() }} محاضرات</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">عدد التقييمات المسجلة</div>
        <div class="stat-value">{{ $evaluations->count() }}</div>
        <div class="stat-note">تسليماتك المكتملة: {{ $completedSubmissionsCount ?? $submissions->count() }}</div>
    </div>
</div>

@php
    $gradedEvaluations = $evaluations->filter(fn ($ev) => !empty($ev['is_graded']))->values();
    $chartLabels = $gradedEvaluations->map(fn ($ev, $i) => data_get($ev, 'title') ?: ('تقييم ' . ($i + 1)))->values();
    $chartPercentages = $gradedEvaluations->map(function ($ev) {
        $sc = (float) (data_get($ev, 'score') ?? 0);
        $mx = (float) (data_get($ev, 'max_score') ?? 20);
        if ($mx <= 0) {
            $mx = 20;
        }
        return round(($sc / $mx) * 100, 1);
    })->values();
@endphp

<div class="panel">
    <div class="panel-title">مؤشر تطور المستوى الأكاديمي (طالع / نازل)</div>
    @if ($chartPercentages->isNotEmpty())
        <div style="position:relative; height:270px; width:100%;">
            <canvas id="studentProgressChart"></canvas>
        </div>
    @else
        <div style="text-align:center;color:#64748b;padding:18px;">
            سيظهر الرسم البياني لمستواك فور رصد أول درجة أو تقييم.
        </div>
    @endif
</div>

<div class="panel">
    <div class="panel-title">التقييمات منذ بداية الدراسة</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>التقييم</th>
                <th>تبع إيه</th>
                <th>جاب كام</th>
                <th>التقدير</th>
                <th>التاريخ</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($evaluations as $ev)
                <tr>
                    <td>
                        <strong>{{ $ev['title'] }}</strong>
                        @if (!empty($ev['feedback']) && $ev['feedback'] !== '-')
                            <div class="item-meta" style="color:#133E71;margin-top:4px;">ملاحظة المعلم: {{ $ev['feedback'] }}</div>
                        @endif
                    </td>
                    <td><span class="badge badge-blue">{{ $ev['related_to'] ?? 'الدورة التعليمية الرئيسية' }}</span></td>
                    <td><strong>{{ $ev['score'] }} / {{ $ev['max_score'] }}</strong></td>
                    <td>
                        @if (empty($ev['is_graded']))
                            <span class="badge badge-amber">{{ $ev['rating'] }}</span>
                        @else
                            <span class="badge badge-green">{{ $ev['rating'] }}</span>
                        @endif
                    </td>
                    <td>{{ $ev['date'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align:center;color:#64748b;padding:18px;">
                        لا توجد تقييمات مسجلة لك بعد (0).
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="panel">
    <div class="panel-title">سجل الحضور والغياب</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>المحاضرة / اليوم</th>
                <th>التاريخ</th>
                <th>الحالة</th>
                <th>ملاحظة</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($attendanceRecords as $rec)
                <tr>
                    <td><strong>{{ $rec['session'] }}</strong></td>
                    <td>{{ $rec['date'] }}</td>
                    <td>
                        @if ($rec['status'] === 'حاضر')
                            <span class="badge badge-green">حاضر</span>
                        @elseif ($rec['status'] === 'غائب')
                            <span class="badge badge-red">غائب</span>
                        @else
                            <span class="badge badge-amber">{{ $rec['status'] }}</span>
                        @endif
                    </td>
                    <td>{{ $rec['note'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align:center;color:#64748b;padding:18px;">
                        لا توجد سجلات حضور أو غياب مسجلة لك حتى الآن (0 حضور / 0 غياب).
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($chartPercentages->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    (function () {
        const ctx = document.getElementById('studentProgressChart');
        if (!ctx || typeof Chart === 'undefined') return;

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    label: 'نسبة الدرجة (%)',
                    data: @json($chartPercentages),
                    borderColor: '#1d4ed8',
                    backgroundColor: 'rgba(29, 78, 216, 0.14)',
                    borderWidth: 3,
                    pointRadius: 5,
                    pointBackgroundColor: '#174986',
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        min: 0,
                        max: 100,
                        ticks: {
                            callback: function (value) { return value + '%'; }
                        }
                    }
                }
            }
        });
    })();
</script>
@endif
@endsection