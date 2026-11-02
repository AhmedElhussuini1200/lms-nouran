<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // فاتورة لكل (طالب + مدرس + شهر)
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->after('student_id')->constrained('admins')->nullOnDelete();
        });
        DB::statement("UPDATE payments p JOIN admins a ON a.id = p.created_by AND a.type = 'teacher' SET p.teacher_id = p.created_by");
        Schema::table('payments', function (Blueprint $table) {
            // الجديد أولاً: يبدأ بـ student_id فيفضل الـ FK مغطى قبل حذف القديم
            $table->unique(['student_id', 'teacher_id', 'month'], 'payments_student_teacher_month_unique');
            $table->dropUnique('payments_student_id_month_unique');
        });

        // دفتر الحركات: كل تحصيل/تعديل على فاتورة صف مستقل لا يتعدل — أرصدة الفاتورة تتحسب منه
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->decimal('amount', 10, 2); // سالب = تصحيح
            $table->string('method', 30)->nullable();
            $table->string('source', 20); // cash | receipt | gateway | adjustment | opening
            $table->string('status', 20)->default('approved'); // pending | approved | rejected
            $table->string('receipt_image')->nullable();
            $table->string('gateway_ref', 100)->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('payer_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['payment_id', 'status']);
            $table->index('approved_at');
        });

        // حركات المحفظة: نوع + ربط بحركة التحصيل (unique يمنع ترحيل نصيب نفس الحركة مرتين)
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->string('type', 30)->nullable()->after('kind'); // share | share_reversal | payout
            $table->foreignId('payment_transaction_id')->nullable()->after('type')->constrained('payment_transactions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->after('reason')->constrained('admins')->nullOnDelete();
            $table->unique(['payment_transaction_id', 'type'], 'wallet_tx_payment_type_unique');
        });

        // نسبة المدرس من التحصيل (null = الافتراضي من config/lms.php)
        Schema::table('admins', function (Blueprint $table) {
            $table->decimal('share_percent', 5, 2)->nullable()->after('price_per_class');
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 50)->nullable();
            $table->decimal('amount', 10, 2);
            $table->date('spent_on');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
            $table->index('spent_on');
        });

        // أرصدة افتتاحية: المدفوع الحالي على كل فاتورة يتحول لحركات (بدون ترحيل أنصبة — اتحسبت قبل كده بالنظام القديم)
        foreach (DB::table('payments')->where('paid_amount', '>', 0)->orderBy('id')->cursor() as $p) {
            $pending = min((float) $p->unverified_amount, (float) $p->paid_amount);
            $approved = round((float) $p->paid_amount - $pending, 2);
            $base = [
                'payment_id' => $p->id, 'method' => $p->method, 'paid_by' => $p->paid_by, 'payer_name' => $p->payer_name,
                'created_at' => $p->paid_at ?? $p->updated_at, 'updated_at' => $p->updated_at,
            ];
            if ($approved > 0) {
                DB::table('payment_transactions')->insert($base + [
                    'amount' => $approved, 'source' => 'opening', 'status' => 'approved',
                    'receipt_image' => $pending > 0 ? null : $p->receipt_image,
                    'reviewed_by' => $p->verified_by, 'approved_at' => $p->paid_at ?? $p->updated_at,
                ]);
            }
            if ($pending > 0) {
                DB::table('payment_transactions')->insert($base + [
                    'amount' => $pending, 'source' => 'receipt', 'status' => 'pending', 'receipt_image' => $p->receipt_image,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn('share_percent');
        });
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropUnique('wallet_tx_payment_type_unique');
            $table->dropConstrainedForeignId('payment_transaction_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn('type');
        });
        Schema::dropIfExists('payment_transactions');
        Schema::table('payments', function (Blueprint $table) {
            $table->unique(['student_id', 'month']);
            $table->dropUnique('payments_student_teacher_month_unique');
            $table->dropConstrainedForeignId('teacher_id');
        });
    }
};
