<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('path', 120)->unique();          // files/{yyyy}/{uuid}.ext – không dùng tên người dùng
            $t->string('original_name', 190);           // chỉ để hiển thị/tải về
            $t->string('mime', 100);
            $t->unsignedBigInteger('size');
            $t->char('sha256', 64)->index();
            $t->foreignId('uploaded_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('library_items', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('title', 190);
            $t->text('description')->nullable();
            $t->string('kind', 20)->default('other');   // genealogy_book|stele|history|photo|other
            $t->foreignId('media_id')->constrained('media');
            $t->string('visibility', 10)->default('members'); // members|admins
            $t->boolean('allow_download')->default(true);
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['kind', 'created_at']);
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('title', 190);
            $t->text('body');                            // văn bản thuần, hiển thị qua e() + xuống dòng
            $t->boolean('is_announcement')->default(false);
            $t->string('status', 10)->default('draft');  // draft|published
            $t->timestamp('published_at')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['status', 'published_at']);
        });

        Schema::create('post_reads', function (Blueprint $t) {
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('read_at');
            $t->primary(['post_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_reads');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('library_items');
        Schema::dropIfExists('media');
    }
};
