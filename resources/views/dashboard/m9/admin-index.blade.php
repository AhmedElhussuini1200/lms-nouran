@extends('dashboard.m9.master')

@section('content')
@php
    $gradeNames = ['1_secondary' => 'الأول الثانوي', '2_secondary' => 'الثاني الثانوي', '3_secondary' => 'الثالث الثانوي'];
    $gradeColors = ['courses' => 'var(--primary)', 'videos' => 'var(--destructive)', 'assignments' => 'var(--color-yellow-500)', 'exams' => 'var(--color-green-500)'];
    $stateColors = ['submitted' => 'var(--primary)', 'under_review' => 'var(--color-yellow-500)', 'graded' => 'var(--color-green-500)', 'returned' => 'var(--destructive)'];
    $chartMonths = collect($months ?? []);
@endphp

<div class="grid gap-5 lg:gap-7.5">
    <div class="grid lg:grid-cols-3 gap-5 lg:gap-7.5 items-stretch">
        <div class="lg:col-span-2">
            <div class="kt-card h-full">
                <div class="kt-card-content flex flex-col place-content-center gap-5 lg:p-7.5">
                    <div class="flex flex-col lg:flex-row lg:items-center gap-7.5">
                        <div class="flex justify-center lg:w-[35%]">
                            <i class="ki-duotone ki-abstract-26 text-primary lms-hero-icon"></i>
                        </div>
                        <div class="flex flex-col gap-4 text-center lg:text-start">
                            <div class="flex flex-col gap-3">
                                <h2 class="text-xl font-semibold text-mono">{{ __('مرحباً،') }} {{ auth('admin')->user()->name }}</h2>
                                <p class="text-sm font-medium text-secondary-foreground">
                                    {{ __('نظرة شاملة على التعليم والتحصيل والأنشطة التي تحتاج متابعتك اليوم.') }}
                                </p>
                            </div>
                            <div class="flex flex-wrap justify-center lg:justify-start gap-2.5">
                                <a class="kt-btn kt-btn-primary" href="{{ route('admin.courses.create') }}"><i class="ki-filled ki-book-open"></i>{{ __('إضافة حصة') }}</a>
                                <a class="kt-btn kt-btn-outline" href="{{ route('admin.videos.create') }}"><i class="ki-filled ki-youtube"></i>{{ __('إضافة فيديو') }}</a>
                                <a class="kt-btn kt-btn-outline" href="{{ route('admin.assignments.create') }}"><i class="ki-filled ki-file-added"></i>{{ __('إضافة واجب') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="lg:col-span-1">
            <div class="kt-card h-full">
                <div class="kt-card-header">
                    <h3 class="kt-card-title">{{ __('الوصول السريع') }}</h3>
                    <i class="ki-filled ki-rocket text-primary text-xl"></i>
                </div>
                <div class="kt-card-content grid gap-3.5">
                    @foreach ([
                        ['admin.exams.create', 'clipboard', 'إنشاء امتحان', 'جهّز امتحاناً جديداً للطلاب'],
                        ['admin.payments.create', 'wallet', 'إنشاء فاتورة', 'سجّل مستحقات الطلاب الشهرية'],
                        ['admin.admins.create', 'people', 'إضافة مستخدم', 'طالب أو مدرس أو ولي أمر'],
                        ['admin.reports.index', 'chart-simple', 'عرض التقارير', 'تابع الأداء والنتائج'],
                    ] as [$route, $icon, $label, $description])
                        <a class="flex items-center gap-3 rounded-lg p-2.5 bg-muted/60 hover:bg-accent transition-colors" href="{{ route($route) }}">
                            <span class="lms-icon-box text-primary"><i class="ki-filled ki-{{ $icon }} text-xl"></i></span>
                            <span class="flex flex-col gap-0.5">
                                <span class="text-sm font-medium text-mono">{{ __($label) }}</span>
                                <span class="text-xs text-secondary-foreground">{{ __($description) }}</span>
                            </span>
                            <i class="ki-filled ki-left text-xs text-muted-foreground ms-auto rtl:rotate-180"></i>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="lms-stats-grid">
        @foreach ([
            ['الطلاب', $stats['students'] ?? 0, 'profile-circle', 'var(--primary)', route('admin.admins.index')],
            ['المدرسين', $stats['teachers'] ?? 0, 'teacher', 'var(--color-violet-500)', route('admin.admins.index')],
            ['الفيديوهات', $stats['videos'] ?? 0, 'youtube', 'var(--destructive)', route('admin.videos.index')],
            ['الحصص', $stats['courses'] ?? 0, 'book-open', 'var(--color-blue-500)', route('admin.courses.index')],
            ['المحصّل', number_format($stats['collected'] ?? 0), 'wallet', 'var(--color-green-500)', route('admin.payments.index')],
            ['المتبقي', number_format($stats['receivable'] ?? 0), 'time', 'var(--color-yellow-500)', route('admin.payments.index')],
        ] as [$label, $value, $icon, $color, $url])
            <a class="kt-card lms-stat-link" href="{{ $url }}">
                <div class="kt-card-content flex items-center gap-3">
                    <span class="lms-icon-box" style="color: {{ $color }}"><i class="ki-filled ki-{{ $icon }} text-2xl"></i></span>
                    <span class="flex flex-col gap-0.5 min-w-0">
                        <span class="text-xs text-secondary-foreground">{{ __($label) }}</span>
                        <span class="text-xl font-semibold text-mono truncate">{{ $value }}@if(in_array($label, ['المحصّل', 'المتبقي'])) <small class="text-xs font-normal">{{ __('ج') }}</small>@endif</span>
                    </span>
                </div>
            </a>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-3 gap-5 lg:gap-7.5 items-stretch">
        <div class="lg:col-span-2">
            <div class="kt-card h-full">
                <div class="kt-card-header">
                    <h3 class="kt-card-title">{{ __('التحصيل الشهري') }}</h3>
                    <a class="kt-btn kt-btn-sm kt-btn-outline" href="{{ route('admin.payments.index') }}"><i class="ki-filled ki-exit-down"></i>{{ __('الحسابات') }}</a>
                </div>
                <div class="kt-card-content flex flex-col gap-3.5">
                    <div class="flex items-center flex-wrap gap-4">
                        <div class="flex items-center gap-1.5"><span class="rounded-full size-2 bg-green-500"></span><span class="text-sm text-secondary-foreground">{{ __('المحصّل') }}</span></div>
                        <div class="flex items-center gap-1.5"><span class="rounded-full size-2" style="background: var(--primary)"></span><span class="text-sm text-secondary-foreground">{{ __('إجمالي الفواتير') }}</span></div>
                    </div>
                    <div id="lms_monthly_collection" class="lms-chart"></div>
                </div>
            </div>
        </div>
        <div>
            <div class="kt-card h-full">
                <div class="kt-card-header">
                    <h3 class="kt-card-title">{{ __('حالات التسليمات') }}</h3>
                    <a class="kt-btn kt-btn-sm kt-btn-ghost" href="{{ route('admin.assignments.index') }}">{{ __('التفاصيل') }}<i class="ki-filled ki-left rtl:rotate-180"></i></a>
                </div>
                <div class="kt-card-content flex flex-col gap-4">
                    <div class="flex flex-col gap-0.5">
                        <span class="text-sm text-secondary-foreground">{{ __('إجمالي التسليمات') }}</span>
                        <div class="flex items-center gap-2.5">
                            <span class="text-3xl font-semibold text-mono">{{ array_sum($submissionStates ?? []) }}</span>
                            @if(($stats['pending_reviews'] ?? 0) > 0)
                                <span class="kt-badge kt-badge-outline kt-badge-warning kt-badge-sm">{{ $stats['pending_reviews'] }} {{ __('ينتظر المراجعة') }}</span>
                            @endif
                        </div>
                    </div>
                    @php $stateTotal = max(1, array_sum($submissionStates ?? [])); @endphp
                    <div class="lms-progress-stack">
                        @foreach ($stateColors as $key => $color)
                            <span style="width: {{ (($submissionStates[$key] ?? 0) / $stateTotal) * 100 }}%; background: {{ $color }}"></span>
                        @endforeach
                    </div>
                    <div class="grid gap-3">
                        @foreach (['submitted' => 'تم التسليم', 'under_review' => 'قيد التصحيح', 'graded' => 'تم التصحيح', 'returned' => 'راجع للتعديل'] as $key => $label)
                            <div class="flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="size-2 rounded-full" style="background: {{ $stateColors[$key] }}"></span>
                                    <span class="text-sm text-secondary-foreground">{{ __($label) }}</span>
                                </div>
                                <span class="text-sm font-medium text-mono">{{ $submissionStates[$key] ?? 0 }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5 lg:gap-7.5 items-stretch">
        <div class="lg:col-span-2">
            <div class="kt-card kt-card-grid h-full min-w-full">
                <div class="kt-card-header">
                    <h3 class="kt-card-title">{{ __('تسليمات بانتظار التصحيح') }}</h3>
                    <div class="kt-input max-w-48">
                        <i class="ki-filled ki-magnifier"></i>
                        <input data-lms-menu-search="#lms_pending_reviews" placeholder="{{ __('بحث في التسليمات') }}" type="text">
                    </div>
                </div>
                <div class="kt-card-table">
                    <div class="kt-scrollable-x-auto">
                        <table class="kt-table kt-table-border" id="lms_pending_reviews">
                            <thead>
                                <tr>
                                    <th><span class="kt-table-col-label">{{ __('الطالب') }}</span></th>
                                    <th><span class="kt-table-col-label">{{ __('الواجب') }}</span></th>
                                    <th><span class="kt-table-col-label">{{ __('التسليم') }}</span></th>
                                    <th><span class="kt-table-col-label">{{ __('الحالة') }}</span></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pendingReviews ?? [] as $submission)
                                    <tr>
                                        <td>
                                            <div class="flex items-center gap-2.5">
                                                <span class="lms-avatar size-8 text-xs">{{ mb_substr($submission->student->name ?? '—', 0, 1) }}</span>
                                                <span class="text-sm font-medium text-mono">{{ $submission->student->name ?? '—' }}</span>
                                            </div>
                                        </td>
                                        <td><span class="text-sm text-foreground">{{ $submission->assignment->title ?? '—' }}</span></td>
                                        <td><span class="text-sm text-secondary-foreground">{{ $submission->submitted_at?->diffForHumans() ?? '—' }}</span></td>
                                        <td><span class="kt-badge kt-badge-outline kt-badge-warning kt-badge-sm">{{ $submission->status->name_ar ?? '—' }}</span></td>
                                        <td><a class="kt-btn kt-btn-sm kt-btn-ghost kt-btn-icon" href="{{ route('admin.assignments.show', $submission->assignment_id) }}"><i class="ki-filled ki-left rtl:rotate-180"></i></a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><div class="lms-empty">{{ __('لا يوجد ما ينتظر التصحيح') }}</div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if(count($pendingReviews ?? []) > 0)
                    <div class="kt-card-footer justify-center md:justify-between flex-col md:flex-row gap-3 text-secondary-foreground text-sm font-medium">
                        <span>{{ __('أحدث التسليمات التي تحتاج مراجعتك') }}</span>
                        <a class="text-primary hover:underline" href="{{ route('admin.assignments.index') }}">{{ __('عرض كل الواجبات') }}</a>
                    </div>
                @endif
            </div>
        </div>
        <div>
            <div class="kt-card h-full">
                <div class="kt-card-header"><h3 class="kt-card-title">{{ __('المحتوى حسب الصف') }}</h3></div>
                <div class="kt-card-content flex flex-col gap-5">
                    @foreach ($contentByGrade ?? [] as $grade => $content)
                        @php $total = max(1, $content['courses'] + $content['videos'] + $content['assignments'] + $content['exams']); @endphp
                        <div class="flex flex-col gap-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-medium text-mono">{{ $gradeNames[$grade] ?? $grade }}</span>
                                <span class="text-xs text-secondary-foreground">{{ $content['students'] }} {{ __('طالب') }}</span>
                            </div>
                            <div class="lms-progress-stack">
                                @foreach (['courses', 'videos', 'assignments', 'exams'] as $key)
                                    <span style="width: {{ ($content[$key] / $total) * 100 }}%; background: {{ $gradeColors[$key] }}" title="{{ $content[$key] }}"></span>
                                @endforeach
                            </div>
                            <div class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-secondary-foreground">
                                <span>{{ $content['courses'] }} {{ __('حصة') }}</span>
                                <span>{{ $content['videos'] }} {{ __('فيديو') }}</span>
                                <span>{{ $content['assignments'] }} {{ __('واجب') }}</span>
                                <span>{{ $content['exams'] }} {{ __('امتحان') }}</span>
                            </div>
                        </div>
                    @endforeach
                    <div class="flex flex-wrap gap-3 pt-2 border-t border-border">
                        <span class="flex items-center gap-1.5 text-xs text-secondary-foreground"><i class="size-2 rounded-full" style="background: var(--primary)"></i>{{ __('حصص') }}</span>
                        <span class="flex items-center gap-1.5 text-xs text-secondary-foreground"><i class="size-2 rounded-full" style="background: var(--destructive)"></i>{{ __('فيديو') }}</span>
                        <span class="flex items-center gap-1.5 text-xs text-secondary-foreground"><i class="size-2 rounded-full bg-yellow-500"></i>{{ __('واجب') }}</span>
                        <span class="flex items-center gap-1.5 text-xs text-secondary-foreground"><i class="size-2 rounded-full bg-green-500"></i>{{ __('امتحان') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5 lg:gap-7.5 items-stretch">
        <div>
            <div class="kt-card h-full">
                <div class="kt-card-header"><h3 class="kt-card-title">{{ __('أنشط المدرسين') }}</h3><i class="ki-filled ki-teacher text-primary text-xl"></i></div>
                <div class="kt-card-content flex flex-col gap-5">
                    @forelse ($topTeachers ?? [] as $teacher)
                        <div class="flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="lms-avatar">{{ mb_substr($teacher->name, 0, 1) }}</span>
                                <div class="flex flex-col gap-0.5 min-w-0">
                                    <span class="font-medium text-sm text-mono truncate">{{ $teacher->name }}</span>
                                    <span class="text-xs text-secondary-foreground">{{ $teacher->courses_count }} {{ __('حصة') }} • {{ $teacher->videos_count }} {{ __('فيديو') }}</span>
                                </div>
                            </div>
                            <span class="kt-badge kt-badge-outline kt-badge-primary kt-badge-sm">{{ $teacher->assignments_count + $teacher->exams_count }} {{ __('تقييم') }}</span>
                        </div>
                    @empty
                        <div class="lms-empty">{{ __('لا يوجد مدرسون بعد') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div>
            <div class="kt-card h-full">
                <div class="kt-card-header">
                    <h3 class="kt-card-title">{{ __('متأخرات التحصيل') }}</h3>
                    <a class="kt-btn kt-btn-sm kt-btn-ghost" href="{{ route('admin.payments.index') }}">{{ __('الكل') }}</a>
                </div>
                <div class="kt-card-content flex flex-col gap-5">
                    @forelse ($overduePayments ?? [] as $payment)
                        <a class="flex items-center justify-between gap-2.5" href="{{ route('admin.payments.edit', $payment->id) }}">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="lms-avatar">{{ mb_substr($payment->student->name ?? '—', 0, 1) }}</span>
                                <div class="flex flex-col gap-0.5 min-w-0">
                                    <span class="font-medium text-sm text-mono truncate">{{ $payment->student->name ?? '—' }}</span>
                                    <span class="text-xs text-secondary-foreground" dir="ltr">{{ $payment->month }}</span>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-1">
                                <span class="text-sm font-semibold text-destructive">{{ number_format($payment->amount - $payment->paid_amount) }} {{ __('ج') }}</span>
                                <span class="text-xs text-secondary-foreground">{{ $payment->status->name_ar ?? '' }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="lms-empty">{{ __('لا توجد متأخرات') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div>
            <div class="kt-card h-full">
                <div class="kt-card-header"><h3 class="kt-card-title">{{ __('لوحة الصدارة') }}</h3><i class="ki-filled ki-medal-star text-yellow-500 text-xl"></i></div>
                <div class="kt-card-content flex flex-col gap-5">
                    @forelse ($leaderboard ?? [] as $index => $row)
                        <div class="flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="lms-avatar {{ $index === 0 ? 'text-yellow-500' : '' }}">{{ $index + 1 }}</span>
                                <div class="flex flex-col gap-0.5 min-w-0">
                                    <span class="font-medium text-sm text-mono truncate">{{ $row['student']->name }}</span>
                                    <span class="text-xs text-secondary-foreground">{{ __($row['student']->grade ?? '') }}</span>
                                </div>
                            </div>
                            <span class="kt-badge kt-badge-outline kt-badge-warning kt-badge-sm">{{ $row['points'] }} {{ __('نقطة') }}</span>
                        </div>
                    @empty
                        <div class="lms-empty">{{ __('لا يوجد نشاط بعد') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var chartElement = document.querySelector('#lms_monthly_collection');
        if (!chartElement || typeof ApexCharts === 'undefined') return;

        var months = @json($chartMonths->keys()->values());
        var invoices = @json($chartMonths->pluck('total')->map(fn ($value) => (float) $value)->values());
        var collected = @json($chartMonths->pluck('paid')->map(fn ($value) => (float) $value)->values());

        var c = window.lmsChartColors();
        var chart = new ApexCharts(chartElement, {
            series: [
                { name: @json(__('إجمالي الفواتير')), data: invoices },
                { name: @json(__('المحصّل')), data: collected }
            ],
            chart: { height: 260, type: 'area', toolbar: { show: false }, fontFamily: 'Cairo, sans-serif' },
            colors: [c.primary, c.success],
            dataLabels: { enabled: false },
            legend: { show: false },
            stroke: { curve: 'smooth', width: 3 },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.22, opacityTo: 0 } },
            xaxis: {
                categories: months,
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: { style: { colors: c.muted, fontSize: '12px' } }
            },
            yaxis: {
                labels: {
                    style: { colors: c.muted, fontSize: '12px' },
                    formatter: function (value) { return Math.round(value).toLocaleString(); }
                }
            },
            grid: { borderColor: c.grid, strokeDashArray: 5 },
            tooltip: { y: { formatter: function (value) { return value.toLocaleString() + ' {{ __('ج') }}'; } } }
        });
        chart.render();
    });
</script>
@endpush
