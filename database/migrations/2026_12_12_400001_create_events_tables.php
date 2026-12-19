<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 24);
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('location', 200)->nullable();
            // Giờ địa phương (Asia/Ho_Chi_Minh). Sự kiện âm lịch: ngày lấy từ lunar_*, starts_at giữ giờ và lần đầu.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_lunar')->default(false);
            $table->unsignedTinyInteger('lunar_day')->nullable();
            $table->unsignedTinyInteger('lunar_month')->nullable();
            $table->boolean('lunar_leap')->default(false);
            $table->string('recurrence', 16)->default('none');
            $table->foreignId('related_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->boolean('registration_required')->default(false);
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->dateTime('registration_deadline')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['recurrence', 'starts_at']);
        });

        Schema::create('event_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 12);
            $table->unsignedTinyInteger('guests_count')->default(0);
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_participants');
        Schema::dropIfExists('events');
    }
};
