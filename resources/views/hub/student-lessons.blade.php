@extends('layouts.app')

@section('title', 'دروسي وفيديوهاتي - El Manassa')

@section('content')
@php
    $videosList = collect($videos ?? []);
    $lessonsList = collect($lessons ?? []);
@endphp

<div class="page-header">
    <div>
        <h1 class="page-heading">دروسي وفيديوهاتي</h1>
        <p class="page-sub">جميع الفيديوهات التعليمية والدروس المتاحة لك في الدورة.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn-outline">العودة للرئيسية</a>
</div>

<div class="panel">
    <div class="panel-title">الفيديوهات التعليمية</div>
    @if ($videosList->isEmpty())
        <p class="page-sub">لا توجد فيديوهات متاحة حالياً.</p>
    @else
        <div class="cards-grid">
            @foreach ($videosList as $vid)
                @php
                    $vidId = data_get($vid, 'id');
                    $courseName = data_get($vid, 'course_name', 'الدورة التعليمية الرئيسية');
                    $isWatched = data_get($vid, 'is_watched');
                    $duration = data_get($vid, 'duration', '');
                    $title = data_get($vid, 'title', 'درس');
                    $description = data_get($vid, 'description', '');
                    $watchedAt = data_get($vid, 'watched_at');
                    $videoUrl = data_get($vid, 'video_url');
                    $ext = strtolower(pathinfo(parse_url((string) $videoUrl, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                    $mimeType = match ($ext) {
                        'webm' => 'video/webm',
                        'mov', 'qt' => 'video/quicktime',
                        'avi' => 'video/x-msvideo',
                        'mkv' => 'video/x-matroska',
                        default => 'video/mp4',
                    };
                @endphp
                <div class="item-card">
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap;">
                            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                <span class="badge badge-blue">{{ $courseName }}</span>
                                @if (!empty($isWatched))
                                    <span class="badge badge-green">تمت المشاهدة</span>
                                @else
                                    <span class="badge badge-amber">لم يُشاهد بعد</span>
                                @endif
                                @if ($duration !== '')
                                    <span class="item-meta">{{ $duration }}</span>
                                @endif
                            </div>
                            <span class="badge" style="background:#f1f5f9;color:#475569;">فيديو شرح</span>
                        </div>
                        <div class="item-title">{{ $title }}</div>
                        @if ($description !== '')
                            <p class="item-desc" style="margin-top:6px;">{{ $description }}</p>
                        @endif
                        @if (!empty($watchedAt))
                            <div class="item-meta" style="color:#166534;margin-bottom:8px;">تاريخ المشاهدة: {{ $watchedAt }}</div>
                        @endif
                    </div>

                    @if (!empty($videoUrl))
                        <video controls preload="metadata"
                               style="width:100%;min-height:220px;max-height:320px;border-radius:10px;background:#000;margin-bottom:8px;display:block;"
                               @if ($vidId !== null && $vidId !== '') onplay="markStudentLessonWatched({{ json_encode((string) $vidId) }})" @endif>
                            <source src="{{ $videoUrl }}" type="{{ $mimeType }}">
                            متصفحك لا يدعم تشغيل الفيديو المباشر.
                        </video>
                        <a href="{{ $videoUrl }}" target="_blank" rel="noopener" class="btn-outline" style="width:100%;text-align:center;margin-bottom:6px;">
                            فتح الفيديو في تبويب مستقل
                        </a>
                    @else
                        <div class="badge badge-amber" style="width:100%;text-align:center;margin-bottom:6px;padding:8px;">
                            لم يتم رفع ملف فيديو لهذا الدرس بعد
                        </div>
                    @endif

                    @if (empty($isWatched) && $vidId !== null && $vidId !== '')
                        <form method="POST" action="{{ route('student.lessons.watched', ['lesson' => $vidId]) }}">
                            @csrf
                            <button type="submit" class="btn-outline" style="width:100%;">تأكيد أنني شاهدت الفيديو</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>

<div class="panel">
    <div class="panel-title">قائمة الدروس المسجلة</div>
    @if ($lessonsList->isEmpty())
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
                @foreach ($lessonsList as $lesson)
                    @php
                        $lessonId = data_get($lesson, 'id', '');
                        $lessonTitle = data_get($lesson, 'title', 'درس #' . $lessonId);
                        $lessonDesc = data_get($lesson, 'description', '-');
                        $rawCreatedAt = data_get($lesson, 'created_at');
                        $formattedDate = '-';
                        if ($rawCreatedAt) {
                            $formattedDate = is_object($rawCreatedAt) && method_exists($rawCreatedAt, 'format')
                                ? $rawCreatedAt->format('Y-m-d')
                                : \Illuminate\Support\Carbon::parse($rawCreatedAt)->format('Y-m-d');
                        }
                    @endphp
                    <tr>
                        <td><strong>{{ $lessonTitle }}</strong></td>
                        <td>{{ $lessonDesc !== '' ? $lessonDesc : '-' }}</td>
                        <td>{{ $formattedDate }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

<script>
function markStudentLessonWatched(lessonId) {
    if (!lessonId) return;
    fetch("{{ url('/student/lessons') }}/" + encodeURIComponent(lessonId) + "/watched", {
        method: "POST",
        headers: {
            "X-CSRF-TOKEN": "{{ csrf_token() }}",
            "Accept": "application/json"
        }
    }).catch(() => {});
}
</script>
@endsection