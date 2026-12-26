@extends('layouts.app')

@section('title', 'دروسي وفيديوهاتي - El Manassa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-heading">دروسي وفيديوهاتي</h1>
        <p class="page-sub">جميع الفيديوهات التعليمية والدروس المتاحة لك في الدورة.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn-outline">العودة للرئيسية</a>
</div>

<div class="panel">
    <div class="panel-title">الفيديوهات التعليمية</div>
    <div class="cards-grid">
        @foreach ($videos as $vid)
            <div class="item-card">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;">
                        <span class="badge badge-blue">{{ $vid['course_name'] }}</span>
                        <span class="item-meta">{{ $vid['duration'] }}</span>
                    </div>
                    <div class="item-title">{{ $vid['title'] }}</div>
                    <p class="item-desc" style="margin-top:6px;">{{ $vid['description'] }}</p>
                </div>
                @if (!empty($vid['video_url']))
                    <a href="{{ $vid['video_url'] }}" target="_blank" rel="noopener" class="btn-primary" style="text-align:center;">فتح وتشغيل الفيديو</a>
                @else
                    <span class="badge badge-amber" style="text-align:center;">بانتظار ربط رابط الفيديو من المدرس</span>
                @endif
            </div>
        @endforeach
    </div>
</div>

<div class="panel">
    <div class="panel-title">قائمة الدروس المسجلة</div>
    @if ($lessons->isEmpty())
        <p class="page-sub">لا توجد دروس إضافية مضافة في قاعدة البيانات حتى الآن.</p>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th>عنوان الدرس</th>
                    <th>الوصف</th>
                    <th>تاريخ الإضافة</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lessons as $lesson)
                    <tr>
                        <td><strong>{{ $lesson->title ?? ('درس #' . $lesson->id) }}</strong></td>
                        <td>{{ $lesson->description ?? '-' }}</td>
                        <td>{{ optional($lesson->created_at)->format('Y-m-d') ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection