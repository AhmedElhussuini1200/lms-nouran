{{-- الشريط العلوي: عنوان الصفحة + مدرس الطالب الحالي + الإشعارات + قائمة الحساب --}}
@php
    $lmsUser = auth('admin')->user();
    $lmsUnreadCount = $unreadNotifications->count();
    $lmsNotifications = $allNotifications->latest()->limit(8)->get();
    $lmsTeacher = $lmsUser->type === 'student' ? currentTeacher($lmsUser) : null;
@endphp
<header class="lms-top">
    <button type="button" class="lms-iconbtn lms-menu-toggle" data-lms-nav-toggle aria-label="{{ __('فتح القائمة') }}">
        <i class="ki-outline ki-burger-menu-5"></i>
    </button>
    <h1 class="lms-top__title">{{ $lmsTitle }}</h1>

    @if ($lmsTeacher)
        <a href="{{ route('admin.enroll.switch') }}" class="lms-chip" title="{{ __('تغيير المدرس') }}">
            <i class="ki-outline ki-teacher fs-4"></i>
            <span>{{ $lmsTeacher->brand_name ?? $lmsTeacher->name }}</span>
        </a>
    @endif

    <div class="dropdown">
        <button type="button" class="lms-iconbtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"
            aria-label="{{ __('الإشعارات') }}@if ($lmsUnreadCount) ({{ $lmsUnreadCount }} {{ __('غير مقروء') }})@endif">
            <i class="ki-outline ki-notification"></i>
            @if ($lmsUnreadCount > 0)<span class="lms-iconbtn__dot"></span>@endif
        </button>
        <div class="dropdown-menu dropdown-menu-end lms-dropdown lms-notify">
            <div class="lms-notify__head">
                <span>{{ __('الإشعارات') }}@if ($lmsUnreadCount) <span class="badge badge-light-danger ms-1">{{ $lmsUnreadCount }}</span>@endif</span>
                @if ($lmsUnreadCount > 0)
                    <a href="{{ route('admin.notifications.mark_all_as_read') }}">{{ __('تعيين الكل كمقروء') }}</a>
                @endif
            </div>
            <div class="lms-notify__list">
                @forelse ($lmsNotifications as $n)
                    <a href="{{ route('admin.notifications.mark_as_read', $n->id) }}" class="lms-notify__item {{ $n->is_read ? '' : 'is-unread' }}">
                        <div class="flex-grow-1">
                            <b>{{ $n->title }}</b>
                            <span>{{ $n->message }}</span>
                            <time datetime="{{ $n->created_at->toIso8601String() }}">{{ $n->created_at->diffForHumans() }}</time>
                        </div>
                    </a>
                @empty
                    <div class="lms-notify__empty">{{ __('لا توجد إشعارات') }}</div>
                @endforelse
            </div>
        </div>
    </div>

    <a href="{{ route('admin.admins.change-mode', isDarkMode() ? 'light' : 'dark') }}" class="lms-iconbtn"
        aria-label="{{ isDarkMode() ? __('الوضع الفاتح') : __('الوضع الداكن') }}" title="{{ isDarkMode() ? __('الوضع الفاتح') : __('الوضع الداكن') }}">
        <i class="ki-outline ki-{{ isDarkMode() ? 'night-day' : 'moon' }}"></i>
    </a>

    <div class="dropdown">
        <button type="button" class="lms-iconbtn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('قائمة الحساب') }}">
            <i class="ki-outline ki-user"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end lms-dropdown">
            <div class="px-3 py-2">
                <div class="fw-bolder">{{ $lmsUser->name }}</div>
                <div class="text-muted fs-8" dir="ltr" style="text-align: start">{{ $lmsUser->email }}</div>
            </div>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="{{ route('admin.admins.profile-info') }}"><i class="ki-outline ki-profile-user"></i>{{ __('الملف الشخصي') }}</a>
            <a class="dropdown-item" href="{{ route('admin.change-language', isArabic() ? 'en' : 'ar') }}"><i class="ki-outline ki-switch"></i>{{ isArabic() ? 'English' : 'العربية' }}</a>
            <div class="dropdown-divider"></div>
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="dropdown-item text-danger"><i class="ki-outline ki-exit-right text-danger"></i>{{ __('تسجيل الخروج') }}</button>
            </form>
        </div>
    </div>
</header>
