<?php

namespace App\Support;

use App\Models\Admin;

/**
 * القائمة الجانبية حسب نوع المستخدم — مصدر واحد للـ sidebar وعنوان الصفحة في الـ header.
 * كل عنصر يظهر فقط للأنواع المسموح لها فعلاً في الكنترولر (ما فيش رابط يودّي على 403).
 */
class DashboardNav
{
    /** @return array<int, array{label: ?string, items: array<int, array{label: string, icon: string, url: string, active: bool}>}> */
    public static function for(Admin $user): array
    {
        $type = $user->type;
        $staff = in_array($type, ['admin', 'teacher']);
        $admin = $type === 'admin';

        $groups = [
            [null, [
                [__('الرئيسية'), 'home-2', 'admin.index', ['admin.index'], true],
            ]],
            [__('التعليم'), [
                [__('الحصص'), 'book-open', 'admin.courses.index', ['admin.courses.*', 'admin.attendance.*', 'admin.live.*'], true, ['admin.courses.calendar']],
                [__('الجدول'), 'calendar', 'admin.courses.calendar', ['admin.courses.calendar'], true],
                [__('الفيديوهات'), 'youtube', 'admin.videos.index', ['admin.videos.*'], true],
                [__('الواجبات'), 'file-sheet', 'admin.assignments.index', ['admin.assignments.*', 'admin.submissions.*'], true],
                [__('الامتحانات'), 'clipboard', 'admin.exams.index', ['admin.exams.*', 'admin.results.*'], true],
                [__('بنك الأسئلة'), 'questionnaire-tablet', 'admin.bank.index', ['admin.bank.*'], $staff],
                [__('المساعد الذكي'), 'artificial-intelligence', 'admin.ai.index', ['admin.ai.*'], $type !== 'parent'],
            ]],
            [__('المتابعة'), [
                [__('طلاب يحتاجون متابعة'), 'shield-search', 'admin.analytics.risk', ['admin.analytics.*'], $staff],
                [__('التقارير'), 'chart-simple', 'admin.reports.index', ['admin.reports.*'], $staff],
                [__('لوحة الصدارة'), 'medal-star', 'admin.leaderboard', ['admin.leaderboard'], $type !== 'parent'],
                [__('الشهادات'), 'award', 'admin.certificates.index', ['admin.certificates.*'], true],
            ]],
            [__('المالية'), [
                [$admin ? __('الفواتير والتحصيل') : __('الفواتير'), 'bill', 'admin.payments.index', ['admin.payments.*', 'admin.onlinepay.*'], true],
                [__('الخزنة'), 'safe-home', 'admin.finance.index', ['admin.finance.*'], $admin],
                [__('محفظتي'), 'wallet', 'admin.wallet', ['admin.wallet'], $type === 'teacher'],
            ]],
            [__('التواصل'), [
                [__('واتساب'), 'whatsapp', 'admin.whatsapp.index', ['admin.whatsapp.index', 'admin.whatsapp.logs'], $staff],
                [__('قوالب الرسائل'), 'messages', 'admin.whatsapp.templates', ['admin.whatsapp.templates*'], $staff],
            ]],
            [__('الإدارة'), [
                [__('المستخدمون'), 'people', 'admin.admins.index', ['admin.admins.index', 'admin.admins.create', 'admin.admins.edit', 'admin.admins.show', 'admin.admins.import-form', 'admin.admins.quick-form'], $admin],
                [__('الأدوار والصلاحيات'), 'shield-tick', 'admin.roles.index', ['admin.roles.*'], $admin],
                [__('جدول الحالات'), 'flag', 'admin.statuses.index', ['admin.statuses.*'], $admin],
                [$admin ? __('الهوية البصرية') : __('هويتي وباقتي'), 'brush', 'admin.branding.index', ['admin.branding.*'], $staff],
                [__('الإعدادات'), 'setting-2', 'admin.settings.index', ['admin.settings.*'], $admin],
                [__('المحذوفات'), 'trash', 'admin.trash', ['admin.trash'], $admin],
            ]],
        ];

        $nav = [];
        foreach ($groups as [$label, $items]) {
            $visible = [];
            foreach ($items as $item) {
                [$text, $icon, $route, $patterns, $show] = $item;
                if (! $show) {
                    continue;
                }
                $visible[] = [
                    'label' => $text,
                    'icon' => $icon,
                    'url' => route($route),
                    'active' => request()->routeIs(...$patterns) && ! request()->routeIs(...($item[5] ?? ['__none__'])),
                ];
            }
            if ($visible) {
                $nav[] = ['label' => $label, 'items' => $visible];
            }
        }

        return $nav;
    }

    /** عنوان الصفحة الحالية = اسم عنصر القائمة النشط */
    public static function activeLabel(array $nav): ?string
    {
        foreach ($nav as $group) {
            foreach ($group['items'] as $item) {
                if ($item['active']) {
                    return $item['label'];
                }
            }
        }

        return null;
    }

    public static function typeLabel(?string $type): string
    {
        return match ($type) {
            'admin' => __('إدارة'),
            'teacher' => __('مدرس'),
            'student' => __('طالب'),
            'parent' => __('ولي أمر'),
            default => '',
        };
    }
}
