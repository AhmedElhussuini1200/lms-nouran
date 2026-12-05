<div class="flex-col fixed top-0 bottom-0 z-20 hidden lg:flex items-stretch shrink-0 w-(--sidebar-width) dark [--kt-drawer-enable:true] lg:[--kt-drawer-enable:false]" data-kt-drawer="true" data-kt-drawer-class="kt-drawer kt-drawer-start flex top-0 bottom-0" id="sidebar">
    <div class="flex flex-col gap-2.5" id="sidebar_header">
        <div class="flex items-center gap-2.5 px-5 h-[70px]">
            <a class="flex items-center gap-2.5 min-w-0" href="{{ route('admin.index') }}">
                <img class="size-[34px] rounded-lg object-cover" src="{{ asset(brand('logo')) }}" alt="{{ brand('site_name') }}">
                <span class="font-semibold text-base text-mono truncate">{{ brand('site_name', __('لوحة التحكم')) }}</span>
            </a>
        </div>
    </div>

    <div class="kt-scrollable-y-auto grow" data-kt-scrollable="true" data-kt-scrollable-dependencies="#sidebar_header, #sidebar_footer" data-kt-scrollable-height="auto" data-kt-scrollable-offset="0px" data-kt-scrollable-wrappers="#sidebar_menu">
        <div class="flex flex-col w-full gap-1 px-3.5 pb-5" id="sidebar_menu">
            @foreach ($lmsNav as $group)
                @if ($group['label'])
                    <div class="pt-4 pb-1 px-2.5 text-xs font-medium text-muted-foreground uppercase">{{ $group['label'] }}</div>
                @endif
                @foreach ($group['items'] as $item)
                    <div class="kt-menu-item {{ $item['active'] ? 'active' : '' }}">
                        <a class="kt-menu-link gap-2.5 py-2 px-2.5 rounded-md kt-menu-item-active:bg-accent/60 kt-menu-link-hover:bg-accent/60" href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif>
                            <span class="kt-menu-icon items-start text-lg text-secondary-foreground kt-menu-item-active:text-mono kt-menu-link-hover:text-mono">
                                <i class="ki-outline ki-{{ $item['icon'] }}"></i>
                            </span>
                            <span class="kt-menu-title text-sm text-foreground font-medium kt-menu-item-active:text-mono kt-menu-link-hover:text-mono">{{ $item['label'] }}</span>
                        </a>
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>

    <div class="flex flex-col gap-2.5" id="sidebar_footer">
        <a class="flex items-center gap-2.5 px-5 py-4 border-t border-border" href="{{ route('admin.admins.profile-info') }}">
            <span class="lms-avatar">{{ mb_substr($lmsUser->name, 0, 1) }}</span>
            <span class="flex flex-col gap-0.5 min-w-0">
                <span class="text-sm font-medium text-mono truncate">{{ $lmsUser->name }}</span>
                <span class="text-xs text-secondary-foreground">{{ \App\Support\DashboardNav::typeLabel($lmsUser->type) }}@if ($lmsUser->type === 'student' && $lmsUser->grade) • {{ __($lmsUser->grade) }}@endif</span>
            </span>
        </a>
    </div>
</div>
