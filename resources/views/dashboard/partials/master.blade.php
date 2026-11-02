<!DOCTYPE html>
@php
    $lmsBrand = brand('primary_color', '#1b84ff');
    $lmsBrand = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $lmsBrand) ? $lmsBrand : '#1b84ff';
    $lmsBrandRgb = implode(', ', sscanf($lmsBrand, '#%02x%02x%02x'));
    $lmsNav = \App\Support\DashboardNav::for(auth('admin')->user());
    $lmsTitle = trim($__env->yieldContent('title')) ?: (\App\Support\DashboardNav::activeLabel($lmsNav) ?? brand('site_name', __('لوحة التحكم')));
@endphp
<html lang="{{ isArabic() ? 'ar' : 'en' }}" dir="{{ isArabic() ? 'rtl' : 'ltr' }}" data-bs-theme="{{ isDarkMode() ? 'dark' : 'light' }}">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $lmsTitle }} — {{ brand('site_name', __('Mission')) }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-primary" content="{{ $lmsBrand }}">
    <meta name="theme-secondary" content="{{ brand('secondary_color', '#17c653') }}">
    <link rel="shortcut icon" href="{{ asset(brand('logo')) }}" />
    <link rel="apple-touch-icon" href="{{ asset(brand('logo')) }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/plugins/custom/fullcalendar/fullcalendar.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
    @if (isArabic())
        <link href="{{ asset('assets/plugins/global/plugins.bundle.rtl.css') }}" rel="stylesheet" type="text/css" />
        <link href="{{ asset('assets/css/style.bundle.rtl.css') }}" rel="stylesheet" type="text/css" />
    @else
        <link href="{{ asset('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
        <link href="{{ asset('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
    @endif
    {{-- لون الهوية يغذّي متغيرات Metronic نفسها بدل ما نكسر عليها بـ !important --}}
    <style>
        :root, [data-bs-theme="light"], [data-bs-theme="dark"] {
            --brand: {{ $lmsBrand }};
            --bs-primary: {{ $lmsBrand }};
            --bs-primary-rgb: {{ $lmsBrandRgb }};
            --bs-primary-active: color-mix(in srgb, {{ $lmsBrand }} 85%, #000);
            --bs-primary-light: color-mix(in srgb, {{ $lmsBrand }} 10%, transparent);
            --bs-primary-inverse: #fff;
            --bs-text-primary: {{ $lmsBrand }};
            --bs-link-color: {{ $lmsBrand }};
            --bs-link-color-rgb: {{ $lmsBrandRgb }};
            --bs-link-hover-color: color-mix(in srgb, {{ $lmsBrand }} 85%, #000);
        }
    </style>
    <link href="{{ asset('assets/css/lms-shell.css') }}?v={{ filemtime(public_path('assets/css/lms-shell.css')) }}" rel="stylesheet" type="text/css" />
    @stack('styles')
</head>

<body id="kt_app_body">
    <div class="lms-shell" id="lms_shell">
        @include('dashboard.partials.aside')
        <div class="lms-backdrop" data-lms-nav-close></div>
        <div class="lms-main">
            @include('dashboard.partials.header')
            <main class="lms-content" id="kt_app_content">
                <div id="kt_app_content_container" class="container-fluid">
                    @yield('content')
                </div>
            </main>
            @include('dashboard.partials.footer')
        </div>
    </div>

    <!--begin::Scrolltop-->
    <div id="kt_scrolltop" class="scrolltop" data-kt-scrolltop="true">
        <i class="ki-outline ki-arrow-up"></i>
    </div>
    <!--end::Scrolltop-->

    @include('dashboard.partials.foot')

    <!--begin::Toast-->
    <div class="position-fixed bottom-0 start-0 p-3 " style="z-index: 1090">
        <div id="kt_docs_toast_toggle" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <img src="{{ asset('placeholder_images/apple-touch-icon.png') }}" class="me-2 theme-light-show"
                    width="20" srcset="">
                <img src="{{ asset('placeholder_images/apple-touch-icon.png') }}" class="me-2 theme-dark-show"
                    width="20" srcset="">
                <strong class="me-auto">{{ __('' . setting('website_name')) }}</strong>
                <small>{{ __('Now') }}</small>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">
                {{ __('Done successfully') }}.
            </div>
        </div>
    </div>
    <!-- end::Toast -->
    <script>
        var sessionHasSuccess = {{ request()->session()->has('success') ? 1 : 0 }};
        var sessionSuccessMessage = @json(session('success'));

        if (sessionHasSuccess) {
            showToast(sessionSuccessMessage || null)
        }

        @if(session('error_message'))
            if (typeof errorAlert === 'function') {
                errorAlert(@json(session('error_message')), 6000);
            }
        @endif
        // القائمة الجانبية على الموبايل
        document.querySelectorAll('[data-lms-nav-toggle]').forEach(function (b) {
            b.addEventListener('click', function () { document.getElementById('lms_shell').classList.toggle('is-nav-open'); });
        });
        document.querySelectorAll('[data-lms-nav-close]').forEach(function (b) {
            b.addEventListener('click', function () { document.getElementById('lms_shell').classList.remove('is-nav-open'); });
        });
        var favIconCounter = {{ $unreadNotifications->count() }};
        var favicon;

        $(document).ready(function() {
            favicon = (typeof Favico !== 'undefined') ? new Favico({
                animation: 'popFade'
            }) : null;

            if (favIconCounter > 0 && favicon)
                favicon.badge(favIconCounter);

            if (typeof KTLayoutSearch !== 'undefined' && document.querySelector('[data-kt-search-element]')) {
                KTLayoutSearch.init();
            }
        });
    </script>
</body>
<!--end::Body-->

</html>
