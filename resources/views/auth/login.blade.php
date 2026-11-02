@extends('auth.layout')
@section('title', __('تسجيل الدخول'))
@section('bubble', __('أهلاً بيك!'))
@section('content')
<h1>{{ __('تسجيل الدخول') }}</h1>
<p>{{ __('ادخل ببريدك وكلمة المرور للوصول إلى حسابك') }}</p>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error_message'))
    <div class="alert alert-danger">{{ session('error_message') }}</div>
@endif

<form id="login-form" action="{{ route('admin.login') }}" method="POST" novalidate
    data-required-email="{{ __('اكتب بريدك الإلكتروني') }}"
    data-invalid-email="{{ __('صيغة البريد الإلكتروني غير صحيحة') }}"
    data-required-password="{{ __('اكتب كلمة المرور') }}"
    data-too-many="{{ __('محاولات كتير — جرّب تاني بعد :seconds ثانية') }}"
    data-expired="{{ __('انتهت صلاحية الصفحة — حدّثها وحاول مرة أخرى') }}"
    data-failed="{{ __('تعذر الاتصال — تأكد من الإنترنت وحاول مرة أخرى') }}"
    data-show-password="{{ __('إظهار كلمة المرور') }}"
    data-hide-password="{{ __('إخفاء كلمة المرور') }}"
    data-say-morning="{{ __('صباح الخير! يلا نذاكر؟') }}"
    data-say-evening="{{ __('مساء الخير! يلا نذاكر؟') }}"
    data-say-email="{{ __('اكتب بريدك وأنا متابعك') }}"
    data-say-hide="{{ __('مش ببص، وعد!') }}"
    data-say-peek="{{ __('هبص بعين واحدة بس') }}"
    data-say-sad="{{ __('أوبس! راجع البيانات وجرّب تاني') }}"
    data-say-happy="{{ __('برافو! يلا بينا') }}">
    @csrf
    <div class="lms-form-alert" id="form-alert" role="alert"></div>

    <div class="lms-field" data-field="email">
        <label for="login-email">{{ __('البريد الإلكتروني') }}</label>
        <div class="lms-field__control">
            <i class="ki-outline ki-sms lms-field__icon"></i>
            <input type="email" name="email" id="login-email" class="form-control" autocomplete="username" inputmode="email" dir="ltr" required autofocus aria-describedby="email-error" />
            <i class="ki-outline ki-check-circle lms-field__ok"></i>
        </div>
        <p class="lms-field__error" id="email-error" role="alert"></p>
    </div>

    <div class="lms-field" data-field="password">
        <label for="login-password">{{ __('كلمة المرور') }}</label>
        <div class="lms-field__control">
            <i class="ki-outline ki-lock lms-field__icon"></i>
            <input type="password" name="password" id="login-password" class="form-control" autocomplete="current-password" dir="ltr" required aria-describedby="password-error caps-hint" />
            <button type="button" class="lms-field__toggle" id="toggle-password" aria-label="{{ __('إظهار كلمة المرور') }}" aria-pressed="false">
                <i class="ki-outline ki-eye"></i>
            </button>
        </div>
        <p class="lms-field__hint" id="caps-hint">{{ __('زر Caps Lock شغال') }}</p>
        <p class="lms-field__error" id="password-error" role="alert"></p>
    </div>

    <div class="lms-form-row">
        <label><input type="checkbox" name="remember_me" value="1" /> {{ __('تذكرني') }}</label>
        <a href="{{ route('admin.password.request') }}" class="fw-bold">{{ __('نسيت كلمة المرور؟') }}</a>
    </div>

    <button type="submit" id="submit-btn" class="btn btn-primary lms-submit">
        <span class="lms-submit__label">{{ __('دخول') }}</span>
        <span class="lms-submit__loading" aria-hidden="true"><span class="spinner-border spinner-border-sm"></span> {{ __('برجاء الانتظار...') }}</span>
        <span class="lms-submit__done" aria-hidden="true"><i class="ki-outline ki-check"></i> {{ __('أهلاً بيك') }}</span>
    </button>
</form>
<div class="lms-auth__foot">{{ __('ليس لديك حساب؟ تواصل مع إدارة المنصة لإنشاء حسابك') }}</div>
@endsection
