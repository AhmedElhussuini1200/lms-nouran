@extends('dashboard.m9.master')

@section('title', __('الطلاب المتعثرون'))

@section('actions')
    <form method="POST" action="{{ route('admin.analytics.alert') }}">
        @csrf
        <button type="submit" class="kt-btn kt-btn-primary">
            <i class="ki-filled ki-message-text"></i>
            {{ __('تنبيه أولياء الأمور واتساب') }}
        </button>
    </form>
@endsection

@section('content')
@php
    $riskCounts = [
        'high' => $students->where('risk', 'high')->count(),
        'medium' => $students->where('risk', 'medium')->count(),
        'low' => $students->where('risk', 'low')->count(),
    ];
    $total = max($students->count(), 1);
    $riskMeta = [
        'high' => ['label' => __('عالي'), 'badge' => 'kt-badge-destructive', 'icon' => 'shield-cross', 'color' => 'var(--destructive)'],
        'medium' => ['label' => __('متوسط'), 'badge' => 'kt-badge-warning', 'icon' => 'information-2', 'color' => 'var(--color-yellow-500)'],
        'low' => ['label' => __('مستقر'), 'badge' => 'kt-badge-success', 'icon' => 'shield-tick', 'color' => 'var(--color-green-500)'],
    ];
    $avgScore = $students->count() ? round($students->avg('avg'), 1) : 0;
@endphp

<div class="grid gap-5 lg:gap-7.5">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-7.5">
        <div class="kt-card">
            <div class="kt-card-content flex items-center gap-3">
                <span class="lms-icon-box text-primary"><i class="ki-filled ki-people text-2xl"></i></span>
                <span class="flex flex-col gap-0.5">
                    <span class="text-xs text-secondary-foreground">{{ __('إجمالي الطلاب') }}</span>
                    <span class="text-xl font-semibold text-mono">{{ $students->count() }}</span>
                </span>
            </div>
        </div>
        @foreach ($riskMeta as $key => $meta)
            <div class="kt-card">
                <div class="kt-card-content flex items-center gap-3">
                    <span class="lms-icon-box" style="color: {{ $meta['color'] }}"><i class="ki-filled ki-{{ $meta['icon'] }} text-2xl"></i></span>
                    <span class="flex flex-col gap-0.5">
                        <span class="text-xs text-secondary-foreground">{{ __('خطر') }} {{ $meta['label'] }}</span>
                        <span class="text-xl font-semibold text-mono">{{ $riskCounts[$key] }}</span>
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-3 gap-5 lg:gap-7.5 items-stretch">
        <div class="kt-card h-full">
            <div class="kt-card-header">
                <h3 class="kt-card-title">{{ __('توزيع مستوى الخطر') }}</h3>
            </div>
            <div class="kt-card-content flex flex-col gap-5">
                @if ($students->isEmpty())
                    <div class="lms-empty">{{ __('لا يوجد طلاب بعد') }}</div>
                @else
                    <div id="lms_risk_donut" class="lms-chart"></div>
                    <div class="flex flex-col gap-3">
                        @foreach ($riskMeta as $key => $meta)
                            <div class="flex flex-col gap-1.5">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="flex items-center gap-1.5 text-secondary-foreground">
                                        <span class="rounded-full size-2" style="background: {{ $meta['color'] }}"></span>{{ $meta['label'] }}
                                    </span>
                                    <span class="font-medium text-mono">{{ round($riskCounts[$key] / $total * 100) }}%</span>
                                </div>
                                <div class="lms-risk-bar"><span style="width: {{ $riskCounts[$key] / $total * 100 }}%; background: {{ $meta['color'] }}"></span></div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-2">
            <div class="kt-card h-full">
                <div class="kt-card-header">
                    <h3 class="kt-card-title">{{ __('معايير التقييم') }}</h3>
                    <span class="text-sm text-secondary-foreground">{{ __('متوسط الدرجات') }}: <b class="text-mono">{{ $avgScore }}%</b></span>
                </div>
                <div class="kt-card-content grid sm:grid-cols-3 gap-4 content-start items-start">
                    <div class="flex flex-col gap-2 rounded-lg p-4 bg-muted/60">
                        <span class="kt-badge kt-badge-destructive kt-badge-outline self-start">{{ __('خطر عالي') }}</span>
                        <span class="text-sm text-secondary-foreground">{{ __('متوسط أقل من 50% أو 3 أيام غياب أو أكثر خلال 30 يوم') }}</span>
                    </div>
                    <div class="flex flex-col gap-2 rounded-lg p-4 bg-muted/60">
                        <span class="kt-badge kt-badge-warning kt-badge-outline self-start">{{ __('خطر متوسط') }}</span>
                        <span class="text-sm text-secondary-foreground">{{ __('متوسط أقل من 65% أو يومين غياب خلال 30 يوم') }}</span>
                    </div>
                    <div class="flex flex-col gap-2 rounded-lg p-4 bg-muted/60">
                        <span class="kt-badge kt-badge-success kt-badge-outline self-start">{{ __('مستقر') }}</span>
                        <span class="text-sm text-secondary-foreground">{{ __('متوسط 65% فأكثر وغياب أقل من يومين') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="kt-card kt-card-grid min-w-full">
        <div class="kt-card-header flex-wrap gap-3">
            <h3 class="kt-card-title">{{ __('قائمة الطلاب') }}</h3>
            <label class="kt-input max-w-64">
                <i class="ki-filled ki-magnifier"></i>
                <input type="text" placeholder="{{ __('ابحث عن طالب') }}" data-lms-menu-search="#lms_risk_table">
            </label>
        </div>
        <div class="kt-card-content">
            <div class="kt-scrollable-x-auto">
                <table class="kt-table" id="lms_risk_table">
                    <thead>
                        <tr>
                            <th class="min-w-[200px]">{{ __('الطالب') }}</th>
                            <th class="min-w-[160px]">{{ __('المتوسط') }}</th>
                            <th class="min-w-[110px]">{{ __('غياب 30 يوم') }}</th>
                            <th class="min-w-[100px]">{{ __('الخطر') }}</th>
                            <th class="w-[150px]"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $s)
                            @php $meta = $riskMeta[$s->risk]; @endphp
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="lms-avatar">{{ mb_substr($s->name, 0, 1) }}</span>
                                        <div class="flex flex-col">
                                            <span class="text-sm font-medium text-mono">{{ $s->name }}</span>
                                            @if ($s->grade)
                                                <span class="text-xs text-secondary-foreground">{{ __($s->grade) }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <div class="lms-risk-bar grow max-w-24"><span style="width: {{ min($s->avg, 100) }}%; background: {{ $meta['color'] }}"></span></div>
                                        <span class="text-sm text-mono">{{ round($s->avg, 1) }}%</span>
                                    </div>
                                </td>
                                <td class="text-sm text-mono">{{ $s->absences }}</td>
                                <td><span class="kt-badge {{ $meta['badge'] }} kt-badge-outline">{{ $meta['label'] }}</span></td>
                                <td class="text-end">
                                    <a class="kt-btn kt-btn-sm kt-btn-outline" href="{{ route('admin.analytics.parent', $s->id) }}">
                                        <i class="ki-filled ki-document"></i>{{ __('تقرير ولي الأمر') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="lms-empty">{{ __('لا يوجد طلاب بعد') }}</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var el = document.querySelector('#lms_risk_donut');
        if (!el || typeof ApexCharts === 'undefined') return;
        var c = window.lmsChartColors();
        new ApexCharts(el, {
            series: @json(array_values($riskCounts)),
            labels: @json(array_column($riskMeta, 'label')),
            chart: { type: 'donut', height: 240, fontFamily: 'Cairo, sans-serif' },
            colors: [c.danger, c.warning, c.success],
            legend: { show: false },
            dataLabels: { enabled: false },
            stroke: { width: 2 },
            plotOptions: { pie: { donut: { size: '72%', labels: { show: true, total: { show: true, label: @json(__('الطلاب')), color: c.muted } } } } }
        }).render();
    });
</script>
@endpush
