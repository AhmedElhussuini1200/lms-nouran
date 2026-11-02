@extends('dashboard.partials.master')
@section('content')
<div class="card mb-6">
    <div class="card-header">
        <h3 class="card-title fw-bold fs-4">{{ __('تعديل الحصة') }}</h3>
        <div class="card-toolbar">
            <a href="{{ route('admin.courses.show',$course->id) }}" class="btn btn-light btn-hover">{{ __('عرض التفاصيل') }}</a>
        </div>
    </div>
    <form action="{{ route('admin.courses.update',$course->id) }}" method="POST" class="ajax-form" data-success-callback="onAjaxSuccess">
        @csrf @method('PUT')
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-8">
                    <label class="form-label fw-semibold fs-6">{{ __('العنوان') }} <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control form-control-lg" required value="{{ old('title',$course->title) }}" />
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold fs-6">{{ __('الصف') }} <span class="text-danger">*</span></label>
                    <select name="grade" data-control="select2" data-placeholder="{{ __('الصف الدراسي') }}" class="form-select form-select-lg" required>
                        @foreach($grades as $k=>$v)
                        <option value="{{ $k }}" {{ old('grade',$course->grade)==$k?'selected':'' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold fs-6">{{ __('المادة') }}</label>
                    <input type="text" name="subject" class="form-control form-control-lg" value="{{ old('subject',$course->subject ?? '') }}" placeholder="مثل: فيزياء, كيمياء, أحياء" />
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold fs-6">{{ __('موعد الحصة') }}</label>
                    <input type="datetime-local" name="scheduled_at" class="form-control form-control-lg" value="{{ old('scheduled_at',$course->scheduled_at?->format('Y-m-d\TH:i')) }}" />
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold fs-6">{{ __('سعر الحصة (جنيه)') }}</label>
                    <input type="number" name="price" class="form-control form-control-lg" min="0" step="0.01" value="{{ old('price',$course->price ?? 0) }}" placeholder="0.00" />
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold fs-6">{{ __('الوصف') }}</label>
                    <textarea name="description" class="form-control form-control-lg" rows="5">{{ old('description',$course->description) }}</textarea>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-3">
            <a href="{{ route('admin.courses.index') }}" class="btn btn-light btn-hover">{{ __('العودة إلى القائمة') }}</a>
            <button type="submit" class="btn btn-primary btn-hover btn-lg">
                <span class="indicator-label">{{ __('حفظ التعديلات') }}</span>
                <span class="indicator-progress d-none">{{ __('جاري الحفظ...') }} <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
            </button>
        </div>
    </form>
</div>
@endsection
