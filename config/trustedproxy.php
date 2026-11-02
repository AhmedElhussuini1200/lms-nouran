<?php

return [
    // عناوين البروكسي/Load Balancer (مفصولة بفاصلة) أو * — فارغ لو nginx مباشرة على السيرفر
    'proxies' => env('TRUSTED_PROXIES'),
];
