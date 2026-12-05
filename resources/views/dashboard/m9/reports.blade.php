@extends('dashboard.m9.master')

@section('title', __('مركز التقارير'))

@section('content')
@php
    $reports = [
        ['admin.reports.grades', 'document', 'var(--primary)', 'الدرجات', 'نتائج الامتحانات لكل طالب', 'Excel'],
        ['admin.reports.attendance', 'calendar-tick', 'var(--color-blue-500)', 'الحضور', 'سجل الحضور والغياب', 'Excel'],
        ['admin.reports.payments', 'wallet', 'var(--color-green-500)', 'المدفوعات', 'الفواتير والمحصّل والمتبقي', 'Excel'],
        ['admin.reports.engagement', 'chart-simple', 'var(--color-yellow-500)', 'التفاعل', 'نشاط الطلاب على المحتوى', 'PDF'],
    ];
@endphp

<div class="grid gap-5 lg:gap-7.5">
    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-5 lg:gap-7.5">
        @foreach ($reports as [$route, $icon, $color, $label, $description, $format])
            <div class="kt-card">
                <div class="kt-card-content flex flex-col gap-5 lg:p-7.5">
                    <div class="flex items-center justify-between">
                        <span class="lms-icon-box size-12!" style="color: {{ $color }}"><i class="ki-filled ki-{{ $icon }} text-2xl"></i></span>
                        <span class="kt-badge kt-badge-outline">{{ $format }}</span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <h3 class="text-base font-semibold text-mono">{{ __('تقرير') }} {{ __($label) }}</h3>
                        <p class="text-sm text-secondary-foreground">{{ __($description) }}</p>
                    </div>
                    <a class="kt-btn kt-btn-outline justify-center" href="{{ route($route) }}">
                        <i class="ki-filled ki-exit-down"></i>{{ __('تحميل') }} {{ $format }}
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <div class="kt-card">
        <div class="kt-card-content flex flex-col sm:flex-row sm:items-center gap-4 lg:p-7.5">
            <span class="lms-icon-box size-12! text-destructive"><i class="ki-filled ki-shield-cross text-2xl"></i></span>
            <div class="flex flex-col gap-1 grow">
                <h3 class="text-base font-semibold text-mono">{{ __('الطلاب المتعثرون') }}</h3>
                <p class="text-sm text-secondary-foreground">{{ __('تحليل الدرجات والغياب لاكتشاف الطلاب الذين يحتاجون متابعة') }}</p>
            </div>
            <a class="kt-btn kt-btn-primary" href="{{ route('admin.analytics.risk') }}">{{ __('عرض التحليل') }}<i class="ki-filled ki-left rtl:rotate-180"></i></a>
        </div>
    </div>
</div>
@endsection
