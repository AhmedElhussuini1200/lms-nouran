<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // كوبون واحد لكل فاتورة
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('status_id')->constrained('coupons')->nullOnDelete();
        });

        // سجل عمليات البوابة: unique يمنع تسجيل نفس العملية مرتين لو الـ callback اتكرر
        Schema::create('payment_gateway_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('gateway_ref', 100);
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->timestamps();
            $table->unique(['provider', 'gateway_ref']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_events');
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
        });
    }
};
