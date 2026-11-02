<!DOCTYPE html>
@php
    // لون هادي ثابت لصفحات الدخول — هوية المنصة/المدرس بتبدأ بعد الدخول
    $lmsBrand = '#5b5bd6';
    $lmsBrandRgb = implode(', ', sscanf($lmsBrand, '#%02x%02x%02x'));
@endphp
<html lang="{{ isArabic() ? 'ar' : 'en' }}" dir="{{ isArabic() ? 'rtl' : 'ltr' }}" data-bs-theme="{{ isDarkMode() ? 'dark' : 'light' }}">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>@yield('title') — {{ brand('site_name') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ asset(brand('logo')) }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (isArabic())
        <link href="{{ asset('assets/plugins/global/plugins.bundle.rtl.css') }}" rel="stylesheet" type="text/css" />
        <link href="{{ asset('assets/css/style.bundle.rtl.css') }}" rel="stylesheet" type="text/css" />
    @else
        <link href="{{ asset('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
        <link href="{{ asset('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
    @endif
    <style>
        :root, [data-bs-theme="light"], [data-bs-theme="dark"] {
            --brand: {{ $lmsBrand }};
            --bs-primary: {{ $lmsBrand }};
            --bs-primary-rgb: {{ $lmsBrandRgb }};
            --bs-primary-active: color-mix(in srgb, {{ $lmsBrand }} 85%, #000);
            --bs-primary-inverse: #fff;
            --bs-link-color: {{ $lmsBrand }};
            --bs-link-color-rgb: {{ $lmsBrandRgb }};
        }
    </style>
    <link href="{{ asset('assets/css/lms-shell.css') }}?v={{ filemtime(public_path('assets/css/lms-shell.css')) }}" rel="stylesheet" type="text/css" />
</head>

<body>
    <div class="lms-auth" id="auth-scene">
        <span class="lms-doodle" dir="ltr" style="top:9%;left:8%;--depth:18px">π</span>
        <span class="lms-doodle" style="bottom:10%;right:9%;--depth:-16px;animation-delay:-3s"><i class="ki-outline ki-book-open"></i></span>
        <span class="lms-doodle" dir="ltr" style="bottom:9%;left:9%;--depth:14px;animation-delay:-5s">x²</span>
        <span class="lms-doodle" style="top:10%;right:9%;--depth:-22px;animation-delay:-2s"><i class="ki-outline ki-pencil"></i></span>
        <span class="lms-doodle" dir="ltr" style="top:50%;left:5%;--depth:24px;animation-delay:-6s">E=mc²</span>
        <span class="lms-doodle" dir="ltr" style="top:52%;right:6%;--depth:20px;animation-delay:-1s">√x</span>
        <span class="lms-doodle" style="top:28%;left:20%;--depth:-12px;animation-delay:-4s"><i class="ki-outline ki-star"></i></span>
        <span class="lms-doodle" dir="ltr" style="bottom:27%;right:20%;--depth:12px;animation-delay:-7s">∑</span>

        <div class="lms-stage">
            <div class="lms-owl-row">
                <svg class="owl" id="owl" data-mood="idle" viewBox="0 0 200 170" aria-hidden="true">
                    <defs>
                        <clipPath id="owl-eye-l"><circle cx="70" cy="86" r="25"/></clipPath>
                        <clipPath id="owl-eye-r"><circle cx="130" cy="86" r="25"/></clipPath>
                    </defs>
                    <path class="owl__foot" d="M62 150h12v12a6 6 0 0 1-12 0zM78 150h12v14a6 6 0 0 1-12 0zM110 150h12v14a6 6 0 0 1-12 0zM126 150h12v12a6 6 0 0 1-12 0z"/>
                    <g class="owl__all">
                        <ellipse class="owl__fur" cx="100" cy="102" rx="70" ry="60"/>
                        <ellipse class="owl__belly" cx="100" cy="124" rx="44" ry="36"/>
                        <g class="owl__eye owl__eye--l">
                            <g class="owl__eyeball">
                                <circle class="owl__white" cx="70" cy="86" r="25"/>
                                <g class="owl__pupil"><circle cx="70" cy="86" r="12"/><circle class="owl__spark" cx="75" cy="81" r="4"/></g>
                            </g>
                            <g clip-path="url(#owl-eye-l)"><rect class="owl__lid" x="44" y="60" width="52" height="52"/></g>
                            <path class="owl__happy" d="M54 90q16-18 32 0"/>
                        </g>
                        <g class="owl__eye owl__eye--r">
                            <g class="owl__eyeball">
                                <circle class="owl__white" cx="130" cy="86" r="25"/>
                                <g class="owl__pupil"><circle cx="130" cy="86" r="12"/><circle class="owl__spark" cx="135" cy="81" r="4"/></g>
                            </g>
                            <g clip-path="url(#owl-eye-r)"><rect class="owl__lid" x="104" y="60" width="52" height="52"/></g>
                            <path class="owl__happy" d="M114 90q16-18 32 0"/>
                        </g>
                        <path class="owl__beak" d="M100 98l-11 8 11 13 11-13z"/>
                        <path class="owl__cap" d="M64 48v16q36 15 72 0V48l-36 13z"/>
                        <path class="owl__cap" d="M100 12l74 28-74 28-74-28z"/>
                        <path class="owl__tassel" d="M100 39l54 8v30"/>
                        <path class="owl__wing owl__wing--l" d="M34 92C10 112 16 150 46 152c16-14 14-46-12-60z"/>
                        <path class="owl__wing owl__wing--r" d="M166 92c24 20 18 58-12 60-16-14-14-46 12-60z"/>
                    </g>
                </svg>
                <div class="lms-bubble" id="owl-bubble" role="status" aria-live="polite">@yield('bubble', __('أهلاً بيك!'))</div>
            </div>
            <main class="lms-auth__box">
                <div class="lms-auth__brand">
                    <img class="lms-auth__logo" alt="" src="{{ asset(brand('logo')) }}" onerror="this.onerror=null;this.src='{{ asset('loges/icon-192.png') }}'" />
                    <span>{{ brand('site_name') }}</span>
                </div>
                @yield('content')
            </main>
        </div>
    </div>
    <script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/lms-auth.js') }}?v={{ filemtime(public_path('assets/js/lms-auth.js')) }}"></script>
    @stack('scripts')
</body>

</html>
