@extends('dashboard.partials.master')
@section('content')
<div class="card"><div class="card-header"><h3 class="card-title fw-bold">{{ __('تحصيل') }}: {{ $payment->student->name ?? '' }} - {{ $payment->month }}</h3><div class="card-toolbar"><a href="{{ route('admin.payments.index') }}" class="btn btn-light">{{ __('رجوع') }}</a></div></div>
<form action="{{ route('admin.payments.update',$payment->id) }}" method="POST" id="payment-update-form" class="ajax-form" data-success-callback="onAjaxSuccess">@csrf @method('PUT')
<div class="card-body"><div class="row g-6">
<div class="alert alert-info">{{ __('المطلوب') }}: <b>{{ $payment->amount }}</b> • {{ __('المدفوع') }}: <b>{{ $payment->paid_amount }}</b> • {{ __('المتبقي') }}: <b>{{ $payment->remaining }}</b></div>
<div class="col-md-4"><label class="form-label required">{{ __('المبلغ المطلوب') }}</label><input type="number" name="amount" class="form-control" required min="0" step="0.01" value="{{ old('amount',$payment->amount) }}" /></div>
<div class="col-md-4"><label class="form-label">{{ __('إجمالي المدفوع') }}</label><input type="number" name="paid_amount" class="form-control" min="0" step="0.01" value="{{ old('paid_amount',$payment->paid_amount) }}" /></div>
<div class="col-md-4"><label class="form-label">{{ __('طريقة الدفع') }}</label><select data-placeholder="{{ __('طريقة الدفع') }}" data-control="select2" name="method" class="form-select"><option value="">{{ __('اختر') }}</option>@foreach(['cash'=>__('كاش'),'vodafone'=>__('فودافون كاش'),'instapay'=>__('انستاباي'),'card'=>__('كارت')] as $k=>$v)<option value="{{ $k }}" {{ old('method',$payment->method)==$k?'selected':'' }}>{{ $v }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">{{ __('الدافع') }}</label><input type="text" name="payer_name" class="form-control" placeholder="{{ __('مثال: والد الطالب') }}" value="{{ old('payer_name', $payment->payer_name ?? $payment->payer->name ?? '') }}" /></div>
@if($payment->payer)<div class="col-md-8"><div class="alert alert-light-success mb-0">{{ __('الدافع المسجل') }}: <b>{{ $payment->payer_label }}</b></div></div>@endif
<div class="col-12"><label class="form-label">{{ __('ملاحظات') }}</label><textarea name="notes" class="form-control" rows="3">{{ old('notes',$payment->notes) }}</textarea></div>
</div></div>
</form>
<div class="card-footer d-flex justify-content-between">
<form action="{{ route('admin.payments.destroy',$payment->id) }}" method="POST" class="ajax-form" data-success-callback="onAjaxSuccess">@csrf @method('DELETE')<button onclick="return confirm('{{ __('هل أنت متأكد؟') }}')" class="btn btn-light-danger">{{ __('حذف') }}</button></form>
<button class="btn btn-primary" form="payment-update-form">{{ __('حفظ التحصيل') }}</button>
</div>
</div>

<div class="card mt-7"><div class="card-header"><h3 class="card-title fw-bold">{{ __('سجل الحركات') }}</h3>@if($payment->teacher)<div class="card-toolbar text-muted fs-7">{{ __('المدرس') }}: <b class="ms-1">{{ $payment->teacher->brand_name ?? $payment->teacher->name }}</b></div>@endif</div>
<div class="card-body p-0"><div class="table-responsive"><table class="table table-row-bordered align-middle gy-3 mb-0">
<thead><tr class="fw-bold text-muted"><th class="ps-6">{{ __('التاريخ') }}</th><th>{{ __('المبلغ') }}</th><th>{{ __('النوع') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('الدافع') }}</th><th class="pe-6">{{ __('الإيصال') }}</th></tr></thead>
<tbody>@forelse($payment->transactions as $tx)<tr>
<td class="ps-6">{{ $tx->created_at->format('Y-m-d H:i') }}</td>
<td class="fw-bold {{ (float) $tx->amount < 0 ? 'text-danger' : '' }}" dir="ltr" style="text-align:start">{{ $tx->amount }}</td>
<td>{{ ['cash'=>__('تحصيل'),'receipt'=>__('إيصال تحويل'),'gateway'=>__('بوابة دفع'),'adjustment'=>__('تصحيح'),'opening'=>__('رصيد افتتاحي')][$tx->source] ?? $tx->source }}</td>
<td><span class="badge badge-light-{{ ['approved'=>'success','pending'=>'warning','rejected'=>'danger'][$tx->status] ?? 'secondary' }}">{{ ['approved'=>__('معتمد'),'pending'=>__('بانتظار المراجعة'),'rejected'=>__('مرفوض')][$tx->status] ?? $tx->status }}</span></td>
<td class="fs-8">{{ $tx->payer_name ?? '—' }}</td>
<td class="pe-6">@if($tx->receipt_image)<a href="{{ asset($tx->receipt_image) }}" target="_blank" class="badge badge-light-info">{{ __('إيصال') }}</a>@else — @endif</td>
</tr>@empty<tr><td colspan="6" class="text-center text-muted py-8">{{ __('لا توجد حركات بعد') }}</td></tr>@endforelse</tbody>
</table></div></div></div>
@endsection
