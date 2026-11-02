@extends('dashboard.partials.master')
@section('content')
@php $riskMap = ['high' => __('خطر'), 'medium' => __('يحتاج متابعة'), 'low' => __('ممتاز')]; @endphp

<!--begin::Hero-->
<div class="card mb-6 overflow-hidden">
    <div class="card-body p-0">
        <div class="d-flex flex-column flex-md-row align-items-md-center gap-4 p-6 hero-lms">
            <div class="flex-grow-1 text-white">
                <h2 class="fw-bolder text-white mb-1">{{ __('مرحباً،') }} {{ auth('admin')->user()->name }}</h2>
                <p class="text-white opacity-90 mb-0">{{ __('متابعة ذكية لأبنائك: المستوى + المخاطر + الفواتير + مين دفع') }}</p>
            </div>
        </div>
        <!--begin::KPI strip-->
        <div class="row g-3">
            @foreach([
                ['l' => __('الأبناء'), 'v' => $stats['students'], 'i' => 'profile-user', 'c' => 'primary'],
                ['l' => __('المستحق الكلي'), 'v' => number_format($stats['due']) . ' ' . __('ج'), 'i' => 'wallet', 'c' => 'warning'],
                ['l' => __('متوسط الأبناء'), 'v' => $stats['avg'] . '%', 'i' => 'chart', 'c' => 'info'],
                ['l' => __('تنبيهات خطر'), 'v' => $stats['alerts'], 'i' => 'shield-cross', 'c' => 'danger'],
            ] as $s)
            <div class="col-6 col-xl-3">
                <div class="d-flex align-items-center gap-2 p-4 border-end border-bottom">
                    <span class="symbol symbol-35px"><span class="symbol-label bg-light-{{ $s['c'] }}"><i class="ki-outline ki-{{ $s['i'] }} fs-2 text-{{ $s['c'] }}"></i></span></span>
                    <span><span class="d-block fs-7 text-muted">{{ $s['l'] }}</span><span class="d-block fs-5 fw-bolder text-gray-900">{{ $s['v'] }}</span></span>
                </div>
            </div>
            @endforeach
        </div>
        <!--end::KPI strip-->
    </div>
</div>
<!--end::Hero-->

@foreach($profiles as $p)
@php $st = $p['student']; @endphp
<div class="card mb-5">
    <div class="card-header">
        <h3 class="card-title fw-bold fs-4">{{ $st->name }} <span class="badge badge-light-info ms-2 fs-5">{{ __($st->grade ?? '') }}</span></h3>
        <div class="card-toolbar d-flex gap-2">
            <span class="badge badge-light-{{ $p['risk'] === 'high' ? 'danger' : ($p['risk'] === 'medium' ? 'warning' : 'success') }} fw-bold px-3 py-1">{{ $riskMap[$p['risk']] }}</span>
            <a href="{{ route('admin.analytics.parent', $st->id) }}" class="btn btn-sm btn-light-primary btn-hover"><i class="ki-outline ki-file-down fs-4 me-1"></i> {{ __('تقرير PDF') }}</a>
        </div>
    </div>
    <div class="card-body py-4">
        <div class="row g-4">
            <div class="col-xl-4">
                <h4 class="fs-6 fw-bold text-muted mb-3">{{ __('إتقان المواد') }} — {{ $p['avg'] ?? '—' }}%</h4>
                @forelse($p['mastery'] as $m)
                <div class="d-flex align-items-center mb-2">
                    <div class="min-w-100px me-2"><span class="fw-bold text-gray-800 fs-6">{{ $m['subject'] }}</span></div>
                    <div class="progress h-6px w-100 me-2"><div class="progress-bar bg-primary" role="progressbar" style="width: {{ min(100, $m['avg']) }}%"></div></div>
                    <span class="text-muted fs-6 fw-bold">{{ $m['avg'] }}%</span>
                </div>
                @empty<p class="text-muted fs-6">{{ __('لا درجات بعد') }}</p>@endforelse
                <div class="d-flex gap-3 mt-3 fs-6 text-muted">
                    <span><i class="ki-outline ki-check-circle fs-4 text-success me-1"></i>{{ __('الحضور') }} {{ $p['attRate'] ?? '—' }}%</span>
                    <span><i class="ki-outline ki-youtube fs-4 text-danger me-1"></i>{{ $p['vidRate'] ?? '—' }}%</span>
                    <span><i class="ki-outline ki-star fs-4 text-warning me-1"></i>{{ $p['points'] }}</span>
                </div>
                @if(!empty($p['reasons']))
                <div class="notice d-flex bg-light-warning rounded border-warning border border-dashed p-3 mt-3">
                    <i class="ki-outline ki-information-5 fs-2 text-warning me-2"></i>
                    <div class="fs-6 text-gray-700">{{ implode(' • ', $p['reasons']) }}</div>
                </div>
                @endif
            </div>
            <div class="col-xl-4">
                <h4 class="fs-6 fw-bold text-muted mb-3">{{ __('درجات الامتحانات') }}</h4>
                @forelse($p['perExam']->take(6) as $x)
                <div class="d-flex align-items-center gap-2 py-1 border-bottom">
                    <span class="fw-semibold text-gray-800 fs-6 flex-grow-1">{{ \Illuminate\Support\Str::limit($x['exam']->title, 35) }}</span>
                    <span class="badge badge-light-{{ $x['passed'] ? 'success' : 'danger' }} fw-bold px-2 py-1">{{ $x['pct'] }}%</span>
                </div>
                @empty<p class="text-muted fs-6">{{ __('لا نتائج بعد') }}</p>@endforelse
            </div>
            <div class="col-xl-4">
                <h4 class="fs-6 fw-bold text-muted mb-3">{{ __('يعمل إيه') }}</h4>
                @forelse(array_slice($p['recommendations'], 0, 4) as $r)
                <div class="d-flex align-items-center gap-1 py-1 border-bottom">
                    <i class="ki-outline ki-arrow-left fs-3 text-primary me-1"></i>
                    <span class="fs-6 fw-semibold text-gray-800">{{ $r['text'] }}</span>
                </div>
                @empty<p class="text-muted fs-6">{{ __('مستواه ممتاز') }}</p>@endforelse
            </div>
        </div>
    </div>
</div>
@endforeach

<!--begin::Invoices-->
<div class="card">
    <div class="card-header">
        <h3 class="card-title fw-bold fs-4">{{ __('الفواتير') }}</h3>
        <span class="card-toolbar"><span class="text-muted fs-6">{{ __('الفاتورة باسم الطالب — والدافع متسجل لوحده') }}</span></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-row-bordered align-middle gy-3 mb-0">
                <thead><tr class="fw-bold text-muted fs-6"><th>{{ __('الطالب') }}</th><th>{{ __('الشهر') }}</th><th>{{ __('المطلوب') }}</th><th>{{ __('المدفوع') }}</th><th>{{ __('المتبقي') }}</th><th>{{ __('الدافع') }}</th><th></th></tr></thead>
                <tbody>
                    @forelse($invoices as $inv)
                    <tr>
                        <td class="fw-bold fs-6">{{ $inv->student->name ?? '' }}</td>
                        <td class="fs-6">{{ $inv->month }}</td>
                        <td class="fs-6">{{ $inv->amount }}</td>
                        <td class="fs-6 text-success">{{ $inv->paid_amount }}</td>
                        <td class="fs-6 text-danger">{{ $inv->remaining }}</td>
                        <td class="fs-6">{{ $inv->payer_label }}</td>
                        <td class="text-end">
                            @if($inv->remaining > 0)
                            <form method="POST" action="{{ route('admin.onlinepay.checkout',$inv->id) }}">@csrf<input type="hidden" name="provider" value="paymob" /><button class="btn btn-sm btn-success btn-hover"><i class="ki-outline ki-wallet fs-4 me-1"></i> {{ __('ادفع لابنك') }}</button></form>
                            @else<span class="badge badge-light-success fw-bold px-2 py-1">{{ __('مدفوع') }}</span>@endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ __('لا فواتير') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<!--end::Invoices-->
@endsection
