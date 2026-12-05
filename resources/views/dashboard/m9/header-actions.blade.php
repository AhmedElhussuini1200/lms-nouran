@if ($lmsTeacher)
    <a class="kt-btn kt-btn-sm kt-btn-outline" href="{{ route('admin.enroll.switch') }}" title="{{ __('تغيير المدرس') }}">
        <i class="ki-filled ki-teacher"></i>
        <span class="hidden md:inline">{{ $lmsTeacher->brand_name ?? $lmsTeacher->name }}</span>
    </a>
@endif

<div class="kt-menu kt-menu-default" data-kt-menu="true">
    <div class="kt-menu-item" data-kt-menu-item-offset="0, 10px" data-kt-menu-item-placement="bottom-end" data-kt-menu-item-toggle="dropdown" data-kt-menu-item-trigger="click">
        <button class="kt-menu-toggle kt-btn kt-btn-icon kt-btn-ghost relative" aria-label="{{ __('الإشعارات') }}">
            <i class="ki-filled ki-notification text-lg"></i>
            @if ($lmsUnreadCount)
                <span class="lms-notification-dot"></span>
            @endif
        </button>
        <div class="kt-menu-dropdown kt-menu-default w-full max-w-[350px] p-0" data-kt-menu-dismiss="true">
            <div class="flex items-center justify-between gap-2.5 px-5 py-3 border-b border-border">
                <span class="text-sm text-mono font-semibold">{{ __('الإشعارات') }}</span>
                @if ($lmsUnreadCount)
                    <a class="text-xs text-primary" href="{{ route('admin.notifications.mark_all_as_read') }}">{{ __('تعيين الكل كمقروء') }} ({{ $lmsUnreadCount }})</a>
                @endif
            </div>
            <div class="lms-notifications kt-scrollable-y-auto">
                @forelse ($lmsNotifications as $notification)
                    <a class="flex flex-col gap-1 px-5 py-3 border-b border-border {{ $notification->is_read ? '' : 'bg-accent/50' }}" href="{{ route('admin.notifications.mark_as_read', $notification->id) }}">
                        <span class="text-sm font-medium text-mono">{{ $notification->title }}</span>
                        <span class="text-xs text-secondary-foreground">{{ $notification->message }}</span>
                        <time class="text-xs text-muted-foreground" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
                    </a>
                @empty
                    <div class="px-5 py-7.5 text-center text-sm text-secondary-foreground">{{ __('لا توجد إشعارات') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<a class="kt-btn kt-btn-icon kt-btn-ghost" href="{{ route('admin.admins.change-mode', isDarkMode() ? 'light' : 'dark') }}" title="{{ isDarkMode() ? __('الوضع الفاتح') : __('الوضع الداكن') }}">
    <i class="ki-filled ki-{{ isDarkMode() ? 'night-day' : 'moon' }} text-lg"></i>
</a>

<div class="kt-menu kt-menu-default" data-kt-menu="true">
    <div class="kt-menu-item" data-kt-menu-item-offset="0, 10px" data-kt-menu-item-placement="bottom-end" data-kt-menu-item-toggle="dropdown" data-kt-menu-item-trigger="click">
        <button class="kt-menu-toggle kt-btn kt-btn-icon kt-btn-ghost" aria-label="{{ __('قائمة الحساب') }}">
            <i class="ki-filled ki-user text-lg"></i>
        </button>
        <div class="kt-menu-dropdown kt-menu-default w-full max-w-[225px]" data-kt-menu-dismiss="true">
            <div class="px-4 py-3 border-b border-border">
                <div class="text-sm font-semibold text-mono">{{ $lmsUser->name }}</div>
                <div class="text-xs text-muted-foreground truncate" dir="ltr">{{ $lmsUser->email }}</div>
            </div>
            <div class="kt-menu-item">
                <a class="kt-menu-link" href="{{ route('admin.admins.profile-info') }}"><i class="ki-filled ki-profile-user"></i><span class="kt-menu-title">{{ __('الملف الشخصي') }}</span></a>
            </div>
            <div class="kt-menu-item">
                <a class="kt-menu-link" href="{{ route('admin.change-language', isArabic() ? 'en' : 'ar') }}"><i class="ki-filled ki-switch"></i><span class="kt-menu-title">{{ isArabic() ? 'English' : 'العربية' }}</span></a>
            </div>
            <div class="kt-menu-item">
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="kt-menu-link w-full text-destructive"><i class="ki-filled ki-exit-right"></i><span class="kt-menu-title">{{ __('تسجيل الخروج') }}</span></button>
                </form>
            </div>
        </div>
    </div>
</div>
