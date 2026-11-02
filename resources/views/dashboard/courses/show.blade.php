@extends('dashboard.partials.master')
@section('content')
<div class="d-flex align-items-center gap-3 mb-6">
    <a href="{{ route('admin.courses.index') }}" class="btn btn-light btn-sm btn-hover">
        <i class="ki-outline ki-arrow-right fs-3 me-1"></i>{{ __('الحصص') }}
    </a>
    <h2 class="fw-bold mb-0 fs-3">{{ $course->title }}</h2>
</div>
<div class="card mb-6">
    <div class="card-body p-6">
        <p class="text-gray-700 fs-6 mb-4">{{ $course->description }}</p>
        <div class="d-flex flex-wrap gap-4 mb-5 pt-4 border-top border-top-dashed">
            <span class="badge badge-light-primary fw-bold px-3 py-2 fs-6">{{ __($course->grade) }}</span>
            <span class="text-muted fs-6">{{ $course->scheduled_at?->format('Y-m-d H:i') ?? '' }}</span>
            <span class="fw-semibold fs-6">{{ $course->teacher->name ?? '' }}</span>
            @if($course->price > 0)
            <span class="badge badge-light-success fw-bold px-3 py-2 fs-6">{{ $course->price }} ج / {{ __('حصة') }}</span>
            @endif
        </div>
    </div>
</div>
@if(in_array(auth('admin')->user()->type,['admin','teacher']))
<div class="d-flex gap-3 mb-5 flex-wrap">
    <a href="{{ route('admin.courses.edit',$course->id) }}" class="btn btn-light-primary btn-hover btn-icon-text">
        <i class="ki-outline ki-edit fs-4 me-1"></i>{{ __('تعديل') }}
    </a>
    <a href="{{ route('admin.attendance.mark',$course->id) }}" class="btn btn-light-success btn-hover btn-icon-text">
        <i class="ki-outline ki-clipboard fs-4 me-1"></i>{{ __('تسجيل الحضور') }}
    </a>
    @if($course->is_live)
    <a href="{{ route('admin.live.room',$course->id) }}" class="btn btn-danger btn-hover btn-icon-text">
        <i class="ki-outline ki-youtube fs-4 me-1"></i>{{ __('دخول البث') }}
    </a>
    @else
    <form method="POST" action="{{ route('admin.live.start',$course->id) }}" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-light-info btn-hover btn-icon-text">
            <i class="ki-outline ki-broadcast fs-4 me-1"></i>{{ __('بدء بث مباشر') }}
        </button>
    </form>
    @endif
    <form action="{{ route('admin.courses.destroy',$course->id) }}" method="POST" class="ajax-form d-inline" data-success-callback="onAjaxSuccess">
        @csrf @method('DELETE')
        <button type="submit" onclick="return confirm('{{ __('هل أنت متأكد؟') }}')" class="btn btn-light-danger btn-hover btn-icon-text">
            <i class="ki-outline ki-trash fs-4 me-1"></i>{{ __('حذف') }}
        </button>
    </form>
</div>
@elseif(auth('admin')->user()->type==='student')
<div class="d-flex gap-3 mb-5 flex-wrap">
    @if($course->is_live)
    <a href="{{ route('admin.live.room',$course->id) }}" class="btn btn-danger btn-hover btn-icon-text">
        <i class="ki-outline ki-youtube fs-4 me-1"></i>{{ __('انضم للبث المباشر') }}
    </a>
    @endif
    @if($course->qr_token)
    <a href="{{ route('admin.attendance.scan',$course->qr_token) }}" class="btn btn-light-success btn-hover btn-icon-text">
        <i class="ki-outline ki-qr fs-4 me-1"></i>{{ __('تسجيل حضوري') }}
    </a>
    @endif
</div>
@endif
<div class="card mb-6">
    <div class="card-header">
        <h3 class="card-title fw-bold fs-4">{{ __('واجب الحصة') }}</h3>
        @if(in_array(auth('admin')->user()->type,['admin','teacher']))
        <div class="card-toolbar">
            <a href="{{ route('admin.assignments.create') }}?course_id={{ $course->id }}" class="btn btn-sm btn-light-primary btn-hover">
                <i class="ki-outline ki-plus fs-3 me-1"></i>{{ __('إضافة واجب') }}
            </a>
        </div>
        @endif
    </div>
    <div class="card-body p-5">
        @forelse($course->assignments as $a)
        <a href="{{ route('admin.assignments.show',$a->id) }}" class="d-flex align-items-center gap-3 p-4 rounded bg-hover-light text-hover-primary border">
            <div class="symbol symbol-40px flex-shrink-0">
                <div class="symbol-label bg-light-success fs-4"><i class="ki-outline ki-file fs-4 text-success"></i></div>
            </div>
            <div class="flex-grow-1">
                <div class="fw-bold text-gray-800 fs-5">{{ $a->title }}</span></div>
                <div class="text-muted fs-6">{{ $a->due_date?->format('m-d') ?? '' }}</div>
            </div>
        </a>
        @empty
        <div class="text-center py-5">
            <i class="ki-outline ki-file fs-1 text-muted mb-3"></i>
            <p class="text-muted fs-5">{{ __('لا واجب مرتبط بهذه الحصة بعد') }}</p>
            @if(in_array(auth('admin')->user()->type,['admin','teacher']))
            <a href="{{ route('admin.assignments.create') }}?course_id={{ $course->id }}" class="btn btn-primary btn-hover btn-icon-text mt-3">
                <i class="ki-outline ki-plus fs-4 me-1"></i>{{ __('إضافة أول واجب') }}
            </a>
            @endif
        </div>
        @endforelse
    </div>
</div>
<div class="card mb-6">
    <div class="card-header">
        <h3 class="card-title fw-bold fs-4">{{ __('امتحان الحصة') }}</h3>
        @if(in_array(auth('admin')->user()->type,['admin','teacher']))
        <div class="card-toolbar">
            <a href="{{ route('admin.exams.create') }}?course_id={{ $course->id }}" class="btn btn-sm btn-light-primary btn-hover">
                <i class="ki-outline ki-plus fs-3 me-1"></i>{{ __('إضافة امتحان') }}
            </a>
        </div>
        @endif
    </div>
    <div class="card-body p-5">
        @forelse($course->exams as $e)
        <a href="{{ route('admin.exams.show',$e->id) }}" class="d-flex align-items-center gap-3 p-4 rounded bg-hover-light text-hover-primary border">
            <div class="symbol symbol-40px flex-shrink-0">
                <div class="symbol-label bg-light-danger fs-4"><i class="ki-outline ki-clipboard fs-4 text-danger"></i></div>
            </div>
            <div class="flex-grow-1">
                <div class="fw-bold text-gray-800 fs-5">{{ $e->title }}</span></div>
                <div class="text-muted fs-6">{{ $e->exam_date?->format('m-d') ?? '' }}</div>
            </div>
        </a>
        @empty
        <div class="text-center py-5">
            <i class="ki-outline ki-clipboard fs-1 text-muted mb-3"></i>
            <p class="text-muted fs-5">{{ __('لا امتحان مرتبط بهذه الحصة بعد') }}</p>
            @if(in_array(auth('admin')->user()->type,['admin','teacher']))
            <a href="{{ route('admin.exams.create') }}?course_id={{ $course->id }}" class="btn btn-primary btn-hover btn-icon-text mt-3">
                <i class="ki-outline ki-plus fs-4 me-1"></i>{{ __('إضافة أول امتحان') }}
            </a>
            @endif
        </div>
        @endforelse
    </div>
</div>
<div class="card mb-6">
    <div class="card-header">
        <h3 class="card-title fw-bold fs-4">{{ __('الحضور') }}</h3>
        <span class="card-toolbar">
            <a href="{{ route('admin.attendance.mark',$course->id) }}" class="btn btn-sm btn-light btn-hover">{{ __('التفاصيل') }}</a>
        </span>
    </div>
    <div class="card-body p-5">
        <div class="d-flex gap-6 text-center justify-content-center">
            <div>
                <div class="fs-2 fw-bolder text-success">{{ $attStats['present'] ?? 0 }}</div>
                <div class="fs-8 text-muted">{{ __('حاضر') }}</div>
            </div>
            <div>
                <div class="fs-2 fw-bolder text-danger">{{ $attStats['absent'] ?? 0 }}</div>
                <div class="fs-8 text-muted">{{ __('غائب') }}</div>
            </div>
            <div>
                <div class="fs-2 fw-bolder text-warning">{{ $attStats['late'] ?? 0 }}</div>
                <div class="fs-8 text-muted">{{ __('متأخر') }}</div>
            </div>
        </div>
    </div>
</div>
@if(in_array(auth('admin')->user()->type,['admin','teacher']) && ($invoices ?? collect())->isNotEmpty())
<div class="card">
    <div class="card-header">
        <h3 class="card-title fw-bold fs-4">{{ __('فواتير شهر الحصة') }} ({{ $month }})</h3>
        <span class="card-toolbar"><span class="text-muted fs-6">{{ __('طلبة نفس الصف') }}</span></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-row-bordered align-middle gy-3 mb-0">
                <thead>
                    <tr class="fw-bold text-muted fs-6">
                        <th>{{ __('الطالب') }}</th>
                        <th>{{ __('المطلوب') }}</th>
                        <th>{{ __('المدفوع') }}</th>
                        <th>{{ __('المتبقي') }}</th>
                        <th>{{ __('الدافع') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoices as $inv)
                    <tr>
                        <td class="fs-6 fw-bold">{{ $inv->student->name ?? '' }}</td>
                        <td class="fs-6">{{ $inv->amount }}</td>
                        <td class="fs-6 text-success">{{ $inv->paid_amount }}</td>
                        <td class="fs-6 text-danger">{{ $inv->remaining }}</td>
                        <td class="fs-6">{{ $inv->payer_label }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
@endsection
