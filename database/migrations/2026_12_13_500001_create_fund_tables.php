<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('fund_categories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 8);
            $table->string('name', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['type', 'name']);
        });

        // Danh mục mặc định (dữ liệu hệ thống, không phải dữ liệu mẫu).
        $now = now();
        foreach ([
            'income' => ['Đóng góp của thành viên', 'Quyên góp giỗ tổ', 'Tiền lãi', 'Thu khác'],
            'expense' => ['Tế lễ, giỗ tổ', 'Tu sửa nhà thờ họ', 'Khuyến học, khuyến tài', 'Thăm hỏi, hiếu hỉ', 'Chi khác'],
        ] as $type => $names) {
            foreach ($names as $name) {
                DB::table('fund_categories')->insert(['type' => $type, 'name' => $name, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        Schema::create('fund_counters', function (Blueprint $table) {
            $table->string('prefix', 12)->primary();   // vd PT-2026
            $table->unsignedInteger('last')->default(0);
        });

        Schema::create('fund_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 24)->nullable()->unique();      // cấp khi xác nhận
            $table->string('type', 8);
            $table->foreignId('category_id')->constrained('fund_categories');
            $table->unsignedBigInteger('amount');                   // VND, số nguyên
            $table->date('occurred_on');
            $table->string('description', 255)->nullable();
            $table->string('counterparty_name', 120)->nullable();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('status', 12)->default('draft');
            $table->foreignId('reversal_of_id')->nullable()->unique()->constrained('fund_transactions');
            $table->string('reversal_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'occurred_on']);
            $table->index(['type', 'category_id']);
        });

        DB::statement('ALTER TABLE fund_transactions ADD CONSTRAINT chk_fund_amount_positive CHECK (amount > 0)');

        // Sổ quỹ bất biến: bản ghi đã xác nhận không thể sửa/xóa, kể cả khi đi vòng qua ứng dụng.
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER fund_transactions_no_update BEFORE UPDATE ON fund_transactions
            FOR EACH ROW
            BEGIN
                IF OLD.status = 'confirmed' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Giao dich quy da xac nhan khong duoc sua';
                END IF;
            END
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER fund_transactions_no_delete BEFORE DELETE ON fund_transactions
            FOR EACH ROW
            BEGIN
                IF OLD.status = 'confirmed' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Giao dich quy da xac nhan khong duoc xoa';
                END IF;
            END
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS fund_transactions_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS fund_transactions_no_delete');
        Schema::dropIfExists('fund_transactions');
        Schema::dropIfExists('fund_counters');
        Schema::dropIfExists('fund_categories');
        Schema::dropIfExists('settings');
    }
};
