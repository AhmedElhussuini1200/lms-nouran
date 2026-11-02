@extends('auth.layout')
@section('title', __('كلمة مرور جديدة'))
@section('content')
<h1>{{ __('كلمة مرور جديدة') }}</h1>
<p>{{ __('اختر كلمة مرور من 8 أحرف على الأقل') }}</p>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form action="{{ route('admin.password.update') }}" method="POST">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}" />
    <div class="mb-6">
        <label for="reset-email">{{ __('البريد الإلكتروني') }}</label>
        <input type="email" name="email" id="reset-email" value="{{ old('email', request('email')) }}" class="form-control" autocomplete="username" dir="ltr" required />
    </div>
    <div class="mb-6">
        <label for="reset-password">{{ __('كلمة المرور الجديدة') }}</label>
        <input type="password" name="password" id="reset-password" class="form-control" autocomplete="new-password" dir="ltr" minlength="8" required />
    </div>
    <div class="mb-6">
        <label for="reset-password-confirm">{{ __('تأكيد كلمة المرور') }}</label>
        <input type="password" name="password_confirmation" id="reset-password-confirm" class="form-control" autocomplete="new-password" dir="ltr" minlength="8" required />
    </div>
    <div class="d-grid">
        <button type="submit" class="btn btn-primary">{{ __('حفظ كلمة المرور') }}</button>
    </div>
</form>
<div class="lms-auth__foot"><a href="{{ route('admin.login-form') }}" class="fw-bold">{{ __('رجوع لتسجيل الدخول') }}</a></div>
@endsection
