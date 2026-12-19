<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('full_name', 120);
            $table->string('display_name', 80)->nullable();
            $table->string('search_name', 255)->index();
            $table->string('gender', 10)->default('unknown');
            $table->unsignedSmallInteger('generation')->nullable()->index();

            $table->date('birth_date')->nullable();
            $table->string('birth_precision', 10)->default('unknown');
            $table->unsignedTinyInteger('birth_lunar_day')->nullable();
            $table->unsignedTinyInteger('birth_lunar_month')->nullable();

            $table->date('death_date')->nullable();
            $table->string('death_precision', 10)->default('unknown');
            $table->unsignedTinyInteger('death_lunar_day')->nullable();
            $table->unsignedTinyInteger('death_lunar_month')->nullable();
            $table->boolean('death_lunar_leap')->default(false);

            $table->string('status', 10)->default('living')->index();
            $table->boolean('is_in_law')->default(false);
            $table->string('hometown', 160)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('burial_place', 160)->nullable();
            $table->text('biography')->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('privacy_level', 10)->default('private');

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('member_id')->nullable()->unique()->after('status')->constrained('members')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('member_id');
        });
        Schema::dropIfExists('members');
    }
};
