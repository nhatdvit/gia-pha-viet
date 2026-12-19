<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Một "gia đình" = một đơn vị bạn đời (chồng/vợ, một bên có thể chưa rõ). Tái hôn = nhiều dòng.
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('husband_id')->nullable()->constrained('members');
            $table->foreignId('wife_id')->nullable()->constrained('members');
            $table->string('kind', 12)->default('marriage');
            $table->unsignedSmallInteger('start_year')->nullable();
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->string('end_reason', 12)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE families ADD CONSTRAINT chk_families_has_partner CHECK (husband_id IS NOT NULL OR wife_id IS NOT NULL)');
        DB::statement('ALTER TABLE families ADD CONSTRAINT chk_families_distinct CHECK (husband_id <> wife_id)');

        Schema::create('family_children', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('members');
            $table->string('relation', 12)->default('biological');
            $table->unsignedSmallInteger('birth_order')->nullable();
            // Mỗi người tối đa MỘT gia đình ruột: cột sinh chỉ có giá trị khi là con ruột, UNIQUE bỏ qua NULL.
            $table->unsignedBigInteger('bio_child_id')->nullable()->storedAs("IF(relation = 'biological', child_id, NULL)");
            $table->timestamps();

            $table->unique(['family_id', 'child_id']);
            $table->unique('bio_child_id');
            $table->index('child_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_children');
        Schema::dropIfExists('families');
    }
};
