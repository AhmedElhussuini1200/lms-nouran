@extends('dashboard.partials.master')
@section('content')
<div class="card mb-6">
    <div class="card-body d-flex flex-column flex-md-row align-items-md-center py-6 px-6">
        <div class="flex-grow-1">
            <h2 class="fw-bold mb-1">{{ __('الحصص الدراسية') }}</h2>
            <p class="text-muted mb-0 fs-6">{{ __('جدول الحصص حسب الصف الدراسي') }}</p>
        </div>
        <div class="mt-4 mt-md-0 d-flex gap-3">
            <form method="GET" action="{{ route('admin.courses.index') }}">
                @if(in_array(auth('admin')->user()->type,['admin','teacher']))
                <select data-placeholder="{{ __('الصف الدراسي') }}" data-control="select2" name="grade" class="form-select form-select-sm w-auto me-2" onchange="this.form.submit()">
                    @foreach($grades as $k=>$v)
                    <option value="{{ $k }}" {{ request('grade')==$k?'selected':'' }}>{{ $v }}</option>
                    @endforeach
                </select>
                @else
                <span class="badge badge-light-info fs-6">{{ __('صفك') }}: {{ gradeLockLabel() }}</span>
                @endif
                @if(auth('admin')->user()->type==='admin' && isset($teachers))
                <select data-placeholder="{{ __('مدرس') }}" data-control="select2" name="teacher" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    <option value="all">{{ __('كل المدرسين') }}</option>
                    @foreach($teachers as $t)
                    <option value="{{ $t->id }}" {{ request('teacher')==$t->id?'selected':'' }}>{{ $t->name }}{{ $t->subject ? ' - '.$t->subject : '' }}</option>
                    @endforeach
                </select>
                @endif
            </form>
            @if(in_array(auth('admin')->user()->type,['admin','teacher']))
            <a href="{{ route('admin.courses.create') }}" class="btn btn-primary btn-hover btn-icon-text">
                <i class="ki-outline ki-plus fs-4 me-1"></i>{{ __('إضافة حصة') }}
            </a>
            <a href="{{ route('admin.courses.quick-form') }}" class="btn btn-light-primary btn-hover btn-icon-text">
                <i class="ki-outline ki-plus fs-4 me-1"></i>{{ __('إضافة سريعة') }}
            </a>
            @endif
            <a href="{{ route('admin.courses.calendar') }}" class="btn btn-light-info btn-hover btn-icon-text">
                <i class="ki-outline ki-calendar fs-4 me-1"></i>{{ __('التقويم') }}
            </a>
        </div>
    </div>
</div>
<div class="row g-5">
    @forelse($courses as $course)
    <div class="col-sm-6 col-xl-4">
        <div class="card card-flush h-100 border-0 hover-shadow">
            <div class="card-body p-5">
                <a href="{{ route('admin.courses.show',$course->id) }}" class="d-block mb-3">
                    <h3 class="fw-bold fs-5 text-gray-900 text-hover-primary">{{ $course->title }}</h3>
                </a>
                <p class="text-muted fs-6 mb-3">{{ \Illuminate\Support\Str::limit($course->description,100) }}</p>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="badge badge-light-primary fw-bold px-3 py-1 fs-6">{{ __($course->grade) }}</span>
                    <span class="text-muted fs-6">{{ $course->scheduled_at?->format('Y-m-d H:i') ?? '' }}</span>
                </div>
                <div class="mt-4 pt-3 border-top border-top-dashed">
                    <div class="d-flex align-items-center">
                        <i class="ki-outline ki-user fs-4 me-2 text-primary"></i>
                        <span class="text-muted fs-6">{{ $course->teacher->name ?? '' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="card text-center py-8">
            <div class="card-body">
                <i class="ki-outline ki-book fs-1 text-muted mb-4"></i>
                <p class="text-muted fs-5 mb-3">{{ __('لا توجد حصص') }}</p>
                @if(in_array(auth('admin')->user()->type,['admin','teacher']))
                <a href="{{ route('admin.courses.create') }}" class="btn btn-primary btn-hover">
                    {{ __('إضافة أول حصة') }}
                </a>
                @endif
            </div>
        </div>
    </div>
    @endforelse
</div>
@if(method_exists($courses,'links'))
<div class="mt-6 d-flex justify-content-center">
    {{ $courses->appends(request()->query())->links() }}
</div>
@endif
@endsection
