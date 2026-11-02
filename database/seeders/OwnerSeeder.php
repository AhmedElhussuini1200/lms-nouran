<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('OWNER_PASSWORD');
        if (app()->isProduction() && strlen((string) $password) < 12) {
            throw new \RuntimeException('OWNER_PASSWORD (12+ chars) is required in production');
        }

        // كلمة المرور بتتحدد عند الإنشاء بس — تشغيل الـ seeder تاني ما يغيرهاش
        $owner = Admin::firstOrCreate(
            ['email' => env('OWNER_EMAIL', 'ahmedsuperadmin@lms.com')],
            [
                'name' => 'Ahmed Elhussini',
                'password' => Hash::make($password ?: 'password'),
                'type' => 'admin',
                'phone' => '01000000000',
            ]
        );

        $role = Role::where('name_en', 'super admin')->first();
        if ($role) {
            $owner->roles()->syncWithoutDetaching([$role->id]);
        }
    }
}
