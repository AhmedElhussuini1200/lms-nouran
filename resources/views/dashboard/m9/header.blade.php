<header class="flex lg:hidden items-center fixed z-10 top-0 start-0 end-0 shrink-0 bg-background border-b border-border h-(--header-height)" id="header">
    <div class="kt-container-fixed flex items-center justify-between flex-wrap gap-3">
        <a class="flex items-center gap-2" href="{{ route('admin.index') }}">
            <img class="size-[34px] rounded-lg object-cover" src="{{ asset(brand('logo')) }}" alt="">
            <span class="font-semibold text-sm text-mono whitespace-nowrap">{{ brand('site_name', __('لوحة التحكم')) }}</span>
        </a>
        <div class="flex items-center gap-1">
            @include('dashboard.m9.header-actions')
            <button class="kt-btn kt-btn-icon kt-btn-sm kt-btn-ghost hover:text-primary" data-kt-drawer-toggle="#sidebar" aria-label="{{ __('فتح القائمة') }}">
                <i class="ki-filled ki-menu text-mono"></i>
            </button>
        </div>
    </div>
</header>
