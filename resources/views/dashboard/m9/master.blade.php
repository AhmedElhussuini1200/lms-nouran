<!DOCTYPE html>
@php
    $lmsUser = auth('admin')->user();
    $lmsNav = \App\Support\DashboardNav::for($lmsUser);
    $lmsTitle = trim($__env->yieldContent('title')) ?: (\App\Support\DashboardNav::activeLabel($lmsNav) ?? brand('site_name', __('لوحة التحكم')));
    $lmsBrand = brand('primary_color', '#1b84ff');
    $lmsBrand = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $lmsBrand) ? $lmsBrand : '#1b84ff';
    $lmsUnreadCount = $unreadNotifications->count();
    $lmsNotifications = $allNotifications->latest()->limit(8)->get();
    $lmsTeacher = $lmsUser->type === 'student' ? currentTeacher($lmsUser) : null;
@endphp
<html class="h-full {{ isDarkMode() ? 'dark' : '' }}" data-kt-theme="true" data-kt-theme-mode="{{ isDarkMode() ? 'dark' : 'light' }}" dir="{{ isArabic() ? 'rtl' : 'ltr' }}" lang="{{ isArabic() ? 'ar' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $lmsTitle }} — {{ brand('site_name', __('Mission')) }}</title>
    <link rel="shortcut icon" href="{{ asset(brand('logo')) }}">
    <link rel="apple-touch-icon" href="{{ asset(brand('logo')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/metronic9/vendors/apexcharts/apexcharts.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/metronic9/vendors/keenicons/styles.bundle.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/metronic9/css/styles.css') }}" rel="stylesheet">
    <style>
        :root, .dark {
            --primary: {{ $lmsBrand }};
            --color-primary: {{ $lmsBrand }};
            --primary-foreground: #ffffff;
            --color-primary-foreground: #ffffff;
            --lms-brand-hex: {{ $lmsBrand }};
        }
    </style>
    <link href="{{ asset('assets/metronic9/css/lms.css') }}?v={{ filemtime(public_path('assets/metronic9/css/lms.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="antialiased flex h-full text-base text-foreground bg-background [--header-height:60px] [--sidebar-width:270px] lg:overflow-hidden bg-mono dark:bg-background">
    <div class="flex grow">
        @include('dashboard.m9.header')

        <div class="flex flex-col lg:flex-row grow pt-(--header-height) lg:pt-0">
            @include('dashboard.m9.sidebar')

            <div class="lms-m9-main flex flex-col grow bg-background lg:border lg:border-input lg:rounded-s-xl lg:ms-(--sidebar-width)">
                <div class="flex flex-col grow kt-scrollable-y-auto lg:[--kt-scrollbar-width:auto] pt-5" id="scrollable_content">
                    <main class="grow" role="content">
                        <div class="pb-5">
                            <div class="kt-container-fixed flex items-center justify-between flex-wrap gap-3">
                                <div class="flex flex-col flex-wrap gap-1">
                                    <h1 class="font-semibold text-xl text-mono">{{ $lmsTitle }}</h1>
                                    <div class="flex items-center gap-1 text-sm font-normal">
                                        <a class="text-secondary-foreground hover:text-primary" href="{{ route('admin.index') }}">{{ __('الرئيسية') }}</a>
                                        @if (! request()->routeIs('admin.index'))
                                            <span class="text-muted-foreground">/</span>
                                            <span class="text-muted-foreground">{{ $lmsTitle }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center flex-wrap gap-1.5 lg:gap-2.5">
                                    @yield('actions')
                                    <div class="hidden lg:flex items-center gap-1">
                                        @include('dashboard.m9.header-actions')
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="kt-container-fixed">
                            @if (session('success'))
                                <div class="lms-alert lms-alert-success" role="alert">
                                    <i class="ki-filled ki-check-circle"></i>
                                    <span>{{ session('success') }}</span>
                                </div>
                            @endif
                            @if (session('error_message'))
                                <div class="lms-alert lms-alert-danger" role="alert">
                                    <i class="ki-filled ki-information-2"></i>
                                    <span>{{ session('error_message') }}</span>
                                </div>
                            @endif

                            @yield('content')
                        </div>
                    </main>

                    <footer class="py-5 mt-5">
                        <div class="kt-container-fixed flex items-center justify-between flex-wrap gap-2 text-sm text-secondary-foreground">
                            <span>&copy; {{ date('Y') }} {{ brand('site_name') }}</span>
                            <span>{{ __('لوحة إدارة المنصة') }}</span>
                        </div>
                    </footer>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/metronic9/js/core.bundle.js') }}"></script>
    <script src="{{ asset('assets/metronic9/vendors/ktui/ktui.min.js') }}"></script>
    <script src="{{ asset('assets/metronic9/vendors/apexcharts/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/metronic9/js/lms.js') }}?v={{ filemtime(public_path('assets/metronic9/js/lms.js')) }}"></script>
    @stack('scripts')
</body>
</html>
