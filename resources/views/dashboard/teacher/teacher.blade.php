@extends('dashboard.partials.master')
@section('content')
{{-- ترحيب + إجراءات سريعة --}}
<div class="hero-lms d-flex flex-column flex-md-row align-items-md-center gap-5 p-7 mb-6">
    <div class="flex-grow-1">
        <h2 class="fw-bolder mb-2">{{ __('مرحباً،') }} {{ auth('admin')->user()->name }}</h2>
        <p class="opacity-75 mb-0">{{ auth('admin')->user()->subject ?: __('لوحة المدرس') }} • {{ count($atRisk ?? []) }} {{ __('طالب يحتاج متابعة') }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.courses.create') }}" class="btn btn-light btn-sm"><i class="ki-outline ki-book-open fs-4"></i> {{ __('حصة') }}</a>
        <a href="{{ route('admin.videos.create') }}" class="btn btn-light btn-sm"><i class="ki-outline ki-youtube fs-4"></i> {{ __('فيديو') }}</a>
        <a href="{{ route('admin.assignments.create') }}" class="btn btn-light btn-sm"><i class="ki-outline ki-file fs-4"></i> {{ __('واجب') }}</a>
        <a href="{{ route('admin.exams.create') }}" class="btn btn-light btn-sm"><i class="ki-outline ki-clipboard fs-4"></i> {{ __('امتحان') }}</a>
    </div>
</div>

{{-- أرقام المحتوى --}}
<div class="row g-5 mb-6">
    @foreach([
        ['l' => __('الحصص'), 'v' => $stats['courses'], 'i' => 'book-open', 'r' => 'admin.courses.index'],
        ['l' => __('الفيديوهات'), 'v' => $stats['videos'], 'i' => 'youtube', 'r' => 'admin.videos.index'],
        ['l' => __('الواجبات'), 'v' => $stats['assignments'], 'i' => 'file', 'r' => 'admin.assignments.index'],
        ['l' => __('الامتحانات'), 'v' => $stats['exams'], 'i' => 'clipboard', 'r' => 'admin.exams.index'],
    ] as $s)
    <div class="col-6 col-xl-3">
        <a href="{{ route($s['r']) }}" class="stat">
            <span class="stat__icon"><i class="ki-outline ki-{{ $s['i'] }}"></i></span>
            <span><span class="stat__value">{{ $s['v'] }}</span><span class="stat__label">{{ $s['l'] }}</span></span>
        </a>
    </div>
    @endforeach
</div>

<div class="row g-5 mb-6">
    {{-- طلاب يحتاجون متابعة --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold">{{ __('طلاب يحتاجون متابعة') }}</h3>
                <div class="card-toolbar"><a href="{{ route('admin.analytics.risk') }}" class="btn btn-sm btn-light">{{ __('عرض الكل') }}</a></div></div>
            <div class="card-body py-4">
                @forelse($atRisk ?? [] as $r)
                <a href="{{ route('admin.analytics.parent', $r['student']->id) }}" class="rec">
                    <span class="lms-avatar">{{ mb_substr($r['student']->name, 0, 1) }}</span>
                    <span class="rec__txt">{{ $r['student']->name }}<small>{{ implode(' • ', array_slice($r['reasons'] ?? [], 0, 2)) }}</small></span>
                    <span class="rec__lvl badge badge-light-danger">{{ $r['avg'] ?? '—' }}%</span>
                </a>
                @empty
                <div class="lms-empty">{{ __('لا يوجد طلاب في دائرة الخطر — استمر') }}</div>
                @endforelse
            </div>
        </div>
    </div>
    {{-- أضعف المواد/الموضوعات --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold">{{ __('أضعف الموضوعات عند طلابك') }}</h3></div>
            <div class="card-body">
                @forelse($weakSubjects ?? [] as $m)
                <div class="mastery">
                    <div class="mastery__top"><span>{{ $m['subject'] }}</span><span>{{ $m['avg'] }}%</span></div>
                    <div class="mastery__bar"><span style="width: {{ max(2, min(100, $m['avg'])) }}%"></span></div>
                </div>
                @empty
                <div class="lms-empty">{{ __('ستظهر هنا نتائج طلابك بعد أول امتحان') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="row g-5">
    @foreach([
        ['t' => __('أحدث الحصص'), 'items' => $recentCourses, 'route' => 'admin.courses.show', 'all' => 'admin.courses.index', 'icon' => 'book-open', 'date' => 'scheduled_at', 'empty' => __('لا توجد حصص بعد')],
        ['t' => __('أحدث الواجبات'), 'items' => $recentAssignments, 'route' => 'admin.assignments.show', 'all' => 'admin.assignments.index', 'icon' => 'file', 'date' => 'due_date', 'empty' => __('لا توجد واجبات بعد')],
        ['t' => __('أحدث الفيديوهات'), 'items' => $recentVideos ?? collect(), 'route' => 'admin.videos.show', 'all' => 'admin.videos.index', 'icon' => 'youtube', 'date' => 'created_at', 'empty' => __('لا توجد فيديوهات بعد')],
    ] as $list)
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold">{{ $list['t'] }}</h3>
                <div class="card-toolbar"><a href="{{ route($list['all']) }}" class="btn btn-sm btn-light">{{ __('الكل') }}</a></div></div>
            <div class="card-body py-4">
                @forelse($list['items'] as $item)
                <a href="{{ route($list['route'], $item->id) }}" class="rec">
                    <i class="ki-outline ki-{{ $list['icon'] }} rec__icon"></i>
                    <span class="rec__txt">{{ $item->title }}<small>{{ $item->{$list['date']}?->format('Y-m-d') ?? '—' }}</small></span>
                </a>
                @empty
                <div class="lms-empty">{{ $list['empty'] }}</div>
                @endforelse
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection
