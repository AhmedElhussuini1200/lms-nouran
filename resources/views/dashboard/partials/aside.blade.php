{{-- القائمة الجانبية: العناصر من App\Support\DashboardNav حسب نوع المستخدم --}}
@php $lmsUser = auth('admin')->user(); @endphp
<aside class="lms-side" id="lms_side" aria-label="{{ __('القائمة الرئيسية') }}">
    <a href="{{ route('admin.index') }}" class="lms-side__brand">
        <img src="{{ brand('logo') ? asset(brand('logo')) : asset('loges/icon-192.png') }}" alt="" />
        <span>{{ brand('site_name', __('لوحة التحكم')) }}</span>
    </a>
    <nav class="lms-nav">
        @foreach ($lmsNav as $group)
            @if ($group['label'])
                <div class="lms-nav__group">{{ $group['label'] }}</div>
            @endif
            @foreach ($group['items'] as $item)
                <a href="{{ $item['url'] }}" class="lms-nav__link {{ $item['active'] ? 'is-active' : '' }}" @if ($item['active']) aria-current="page" @endif>
                    <i class="ki-outline ki-{{ $item['icon'] }}"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        @endforeach
    </nav>
    <a href="{{ route('admin.admins.profile-info') }}" class="lms-side__user">
        <span class="lms-avatar">{{ mb_substr($lmsUser->name, 0, 1) }}</span>
        <div>
            <b>{{ $lmsUser->name }}</b>
            <small>{{ \App\Support\DashboardNav::typeLabel($lmsUser->type) }}@if ($lmsUser->type === 'student' && $lmsUser->grade) • {{ __($lmsUser->grade) }}@endif</small>
        </div>
    </a>
</aside>
