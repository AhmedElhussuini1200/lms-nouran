<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // الإنتاج: حساب المالك والبيانات الأساسية فقط — لا حسابات تجريبية بكلمات سر معروفة
        if (app()->isProduction()) {
            $this->call([StatusSeeder::class, RoleSeeder::class, OwnerSeeder::class]);

            return;
        }

        $this->call([
            TeacherSeeder::class,
            StatusSeeder::class,
            LmsDemoSeeder::class,
            RoleSeeder::class,
        ]);
    }
}
