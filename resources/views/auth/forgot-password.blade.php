@extends('auth.layout')
@section('title', __('استعادة كلمة المرور'))
@section('content')
<h1>{{ __('نسيت كلمة المرور؟') }}</h1>
<p>{{ __('اكتب بريدك وهنبعتلك رابط لتعيين كلمة مرور جديدة') }}</p>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form action="{{ route('admin.password.email') }}" method="POST">
    @csrf
    <div class="mb-6">
        <label for="forgot-email">{{ __('البريد الإلكتروني') }}</label>
        <input type="email" name="email" id="forgot-email" value="{{ old('email') }}" class="form-control" autocomplete="username" dir="ltr" required autofocus />
    </div>
    <div class="d-grid">
        <button type="submit" class="btn btn-primary">{{ __('إرسال رابط الاستعادة') }}</button>
    </div>
</form>
<div class="lms-auth__foot"><a href="{{ route('admin.login-form') }}" class="fw-bold">{{ __('رجوع لتسجيل الدخول') }}</a></div>
@endsection
