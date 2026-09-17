<!DOCTYPE html>
<html
    @if (!isArabic()) lang="en" dir="ltr" style="direction:ltr" @else lang="ar" dir="rtl"
style="direction:rtl" @endif
    data-theme-mode="{{ setting('theme_mode') ?? 'light' }}" data-theme="{{ setting('theme_mode') ?? 'light' }}">
<head>
    <title>{{ brand('site_name') }} — {{ __('Reset Password') }}</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="shortcut icon" href="{{ asset(brand('logo')) }}" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
    @if (isArabic())
        <link href="{{ asset('assets/plugins/global/plugins.bundle.rtl.css') }}" rel="stylesheet" type="text/css" />
        <link href="{{ asset('assets/css/style.bundle.rtl.css') }}" rel="stylesheet" type="text/css" />
    @else
        <link href="{{ asset('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
        <link href="{{ asset('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
    @endif
</head>
<body id="kt_body" class="app-blank bgi-size-cover bgi-attachment-fixed bgi-position-center">
    <div class="d-flex flex-column flex-root" id="kt_app_root">
        <style>
            body { background-image: url('{{ asset('assets/media/auth/bg6.jpg') }}'); }
            [data-bs-theme="dark"] body { background-image: url('{{ asset('assets/media/auth/bg10-dark.jpeg') }}'); }
        </style>
        <div class="d-flex flex-lg-row-auto justify-content-center m-auto">
            <div class="bg-body d-flex flex-column flex-center rounded-4 w-md-600px p-10">
                <div class="d-flex flex-center flex-column align-items-stretch h-lg-100 w-md-400px">
                    <div class="d-flex flex-center flex-column flex-column-fluid pb-15 pb-lg-20">
                        <form class="form w-100" action="{{ route('admin.password.update') }}" method="POST">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}" />
                            <div class="text-center mb-11">
                                <img alt="{{ brand('site_name') }}" src="{{ asset(brand('logo')) }}" class="h-80px mb-5 rounded" />
                                <h1 class="text-gray-900 fw-bolder mb-3">{{ __('Reset Password') }}</h1>
                            </div>
                            @if ($errors->any())
                                <div class="alert alert-danger">{{ $errors->first() }}</div>
                            @endif
                            <div class="fv-row mb-8">
                                <input type="email" placeholder="{{ __('Email') }}" name="email" value="{{ old('email', request('email')) }}"
                                    autocomplete="off" class="form-control bg-transparent" required />
                            </div>
                            <div class="fv-row mb-8">
                                <input type="password" placeholder="{{ __('New Password') }}" name="password"
                                    autocomplete="new-password" class="form-control bg-transparent" required />
                            </div>
                            <div class="fv-row mb-8">
                                <input type="password" placeholder="{{ __('Confirm Password') }}" name="password_confirmation"
                                    autocomplete="new-password" class="form-control bg-transparent" required />
                            </div>
                            <div class="d-grid mb-10">
                                <button type="submit" class="btn btn-primary">
                                    <span class="indicator-label">{{ __('Reset Password') }}</span>
                                </button>
                            </div>
                            <div class="text-center">
                                <a href="{{ route('admin.login-form') }}" class="link-primary">{{ __('Back to Sign In') }}</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
</body>
</html>
