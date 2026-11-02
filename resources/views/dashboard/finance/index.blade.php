@extends('dashboard.partials.master')
@section('content')
<div class="card mb-7"><div class="card-body d-flex flex-column flex-md-row align-items-md-center py-6 px-6">
<div class="flex-grow-1"><h2 class="fw-bold mb-2">{{ __('الخزنة') }}</h2><p class="text-muted mb-0">{{ __('إيراد الشهر، أنصبة المدرسين، المصروفات، والصافي') }}</p></div>
<form method="GET" action="{{ route('admin.finance.index') }}" class="mt-4 mt-md-0"><input type="month" name="month" class="form-control w-auto" value="{{ $month }}" onchange="this.form.submit()" /></form>
</div></div>

<div class="row g-5 mb-7">
@foreach([
    ['label' => __('التحصيل المعتمد'), 'value' => $overview['income'], 'color' => 'success', 'hint' => __('كل ما اتحصّل واتأكد خلال الشهر')],
    ['label' => __('أنصبة المدرسين'), 'value' => $overview['shares'], 'color' => 'info', 'hint' => __('المستحق للمدرسين من تحصيل الشهر')],
    ['label' => __('المصروفات'), 'value' => $overview['expenses'], 'color' => 'danger', 'hint' => __('إيجار، مرتبات، مطبوعات...')],
    ['label' => __('الصافي'), 'value' => $overview['net'], 'color' => $overview['net'] >= 0 ? 'primary' : 'danger', 'hint' => __('التحصيل − الأنصبة − المصروفات')],
] as $card)
<div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body py-6">
<div class="text-muted fs-7 fw-semibold mb-2">{{ $card['label'] }}</div>
<div class="fs-2x fw-bolder text-{{ $card['color'] }}" dir="ltr" style="text-align:start">{{ number_format($card['value'], 2) }}</div>
<div class="text-muted fs-8 mt-2">{{ $card['hint'] }}</div>
</div></div></div>
@endforeach
</div>
@if($overview['pending'] > 0)
<div class="alert alert-warning d-flex align-items-center mb-7"><i class="ki-outline ki-time fs-2 me-3"></i><div>{{ __('إيصالات بانتظار الاعتماد') }}: <b>{{ number_format($overview['pending'], 2) }}</b> {{ __('ج') }} — {{ __('غير محسوبة في التحصيل') }}. <a href="{{ route('admin.payments.index') }}" class="fw-bold">{{ __('راجعها') }}</a></div></div>
@endif

<div class="card mb-7"><div class="card-header"><h3 class="card-title fw-bold">{{ __('حسابات المدرسين') }}</h3><div class="card-toolbar text-muted fs-7">{{ __('صُرف هذا الشهر') }}: <b class="ms-1">{{ number_format($overview['payouts'], 2) }}</b></div></div>
<div class="card-body p-0"><div class="table-responsive"><table class="table table-row-bordered align-middle gy-4 mb-0">
<thead><tr class="fw-bold text-muted"><th class="ps-6">{{ __('المدرس') }}</th><th>{{ __('تحصيل الشهر') }}</th><th>{{ __('النسبة %') }}</th><th>{{ __('نصيب الشهر') }}</th><th>{{ __('الرصيد المستحق') }}</th><th class="pe-6">{{ __('صرف') }}</th></tr></thead>
<tbody>@forelse($teachers as $row)<tr>
<td class="ps-6 fw-bold">{{ $row['teacher']->brand_name ?? $row['teacher']->name }}<div class="text-muted fw-normal fs-8">{{ $row['teacher']->subject }}</div></td>
<td>{{ number_format($row['collected'], 2) }}</td>
<td><form method="POST" action="{{ route('admin.finance.share', $row['teacher']->id) }}" class="d-flex gap-2">@csrf @method('PUT')
<input type="number" name="share_percent" class="form-control form-control-sm w-80px" min="0" max="100" step="0.01" value="{{ $row['teacher']->share_percent }}" placeholder="{{ $row['percent'] }}" aria-label="{{ __('النسبة %') }}" />
<button class="btn btn-sm btn-light">{{ __('حفظ') }}</button></form></td>
<td class="text-info">{{ number_format($row['share'], 2) }}</td>
<td class="fw-bolder {{ $row['balance'] < 0 ? 'text-danger' : 'text-success' }}" dir="ltr" style="text-align:start">{{ number_format($row['balance'], 2) }}</td>
<td class="pe-6">@if($row['balance'] > 0)<form method="POST" action="{{ route('admin.finance.payout', $row['teacher']->id) }}" class="d-flex gap-2" onsubmit="return confirm('{{ __('تأكيد صرف المبلغ للمدرس؟') }}')">@csrf
<input type="number" name="amount" class="form-control form-control-sm w-100px" min="0.01" max="{{ $row['balance'] }}" step="0.01" value="{{ $row['balance'] }}" aria-label="{{ __('المبلغ') }}" required />
<button class="btn btn-sm btn-primary">{{ __('صرف') }}</button></form>@else<span class="text-muted fs-8">{{ __('لا يوجد مستحق') }}</span>@endif</td>
</tr>@empty<tr><td colspan="6" class="text-center text-muted py-10">{{ __('لا يوجد مدرسين') }}</td></tr>@endforelse</tbody>
</table></div></div></div>

<div class="card"><div class="card-header"><h3 class="card-title fw-bold">{{ __('مصروفات الشهر') }}</h3></div>
<div class="card-body">
<form method="POST" action="{{ route('admin.finance.expenses.store') }}" class="row g-4 align-items-end mb-6">@csrf
<div class="col-md-4"><label class="form-label required">{{ __('البند') }}</label><input type="text" name="title" class="form-control" required maxlength="255" placeholder="{{ __('مثال: إيجار القاعة') }}" /></div>
<div class="col-md-2"><label class="form-label">{{ __('التصنيف') }}</label><select name="category" class="form-select"><option value="">—</option>@foreach(['rent'=>__('إيجار'),'salaries'=>__('مرتبات'),'printing'=>__('مطبوعات'),'utilities'=>__('مرافق'),'other'=>__('أخرى')] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label required">{{ __('المبلغ') }}</label><input type="number" name="amount" class="form-control" required min="0.01" step="0.01" /></div>
<div class="col-md-2"><label class="form-label required">{{ __('التاريخ') }}</label><input type="date" name="spent_on" class="form-control" required value="{{ $month === date('Y-m') ? date('Y-m-d') : $month . '-01' }}" /></div>
<div class="col-md-2"><button class="btn btn-primary w-100">{{ __('إضافة مصروف') }}</button></div>
</form>
<div class="table-responsive"><table class="table table-row-bordered align-middle gy-3 mb-0">
<thead><tr class="fw-bold text-muted"><th>{{ __('التاريخ') }}</th><th>{{ __('البند') }}</th><th>{{ __('التصنيف') }}</th><th>{{ __('المبلغ') }}</th><th></th></tr></thead>
<tbody>@forelse($expenses as $e)<tr>
<td>{{ $e->spent_on->format('Y-m-d') }}</td><td class="fw-bold">{{ $e->title }}</td><td class="text-muted">{{ $e->category ?? '—' }}</td><td class="text-danger">{{ number_format($e->amount, 2) }}</td>
<td class="text-end"><form method="POST" action="{{ route('admin.finance.expenses.destroy', $e->id) }}" onsubmit="return confirm('{{ __('حذف المصروف؟') }}')">@csrf @method('DELETE')<button class="btn btn-sm btn-light-danger">{{ __('حذف') }}</button></form></td>
</tr>@empty<tr><td colspan="5" class="text-center text-muted py-8">{{ __('لا توجد مصروفات مسجلة لهذا الشهر') }}</td></tr>@endforelse</tbody>
</table></div>
</div></div>
@endsection
