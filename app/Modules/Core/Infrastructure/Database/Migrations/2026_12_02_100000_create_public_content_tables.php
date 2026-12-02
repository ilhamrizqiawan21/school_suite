<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_sections', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('page', 60);
            $table->string('key', 60);
            $table->string('type', 30)->default('text');
            $table->boolean('visible')->default(true);
            $table->timestamp('visible_from')->nullable();
            $table->timestamp('visible_until')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('eyebrow', 200)->nullable();
            $table->string('title', 400)->nullable();
            $table->text('subtitle')->nullable();
            $table->text('body')->nullable();
            $table->string('cta_label', 120)->nullable();
            $table->string('cta_url', 500)->nullable();
            $table->string('media_path', 500)->nullable();
            $table->string('media_alt', 200)->nullable();
            $table->json('options')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'page', 'key']);
            $table->index(['school_id', 'page', 'sort_order']);
            $table->index(['school_id', 'type']);
        });

        Schema::create('public_section_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('section_id')->constrained('public_sections')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamp('visible_from')->nullable();
            $table->timestamp('visible_until')->nullable();
            $table->string('title', 300)->nullable();
            $table->text('subtitle')->nullable();
            $table->text('body')->nullable();
            $table->string('badge', 80)->nullable();
            $table->string('icon', 80)->nullable();
            $table->string('image_path', 500)->nullable();
            $table->string('image_alt', 200)->nullable();
            $table->string('link_url', 500)->nullable();
            $table->string('link_label', 120)->nullable();
            $table->json('meta')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['section_id', 'sort_order']);
            $table->index(['section_id', 'visible', 'sort_order']);
        });

        Schema::create('public_content_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->unsignedInteger('revision_no');
            $table->string('status', 20);
            $table->json('snapshot');
            $table->string('note', 255)->nullable();
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('restored_from_revision_no')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'revision_no']);
            $table->index(['school_id', 'status', 'publish_at']);
        });

        Schema::create('public_videos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('title', 250);
            $table->string('youtube_id', 20)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('visible')->default(true);
            $table->json('meta')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'visible', 'sort_order']);
            $table->index(['school_id', 'is_featured']);
        });

        Schema::create('public_service_catalog', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('code', 60);
            $table->boolean('available')->default(true);
            $table->string('maintenance_message', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('visible')->default(true);
            $table->string('label_override', 80)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_service_catalog');
        Schema::dropIfExists('public_videos');
        Schema::dropIfExists('public_content_revisions');
        Schema::dropIfExists('public_section_items');
        Schema::dropIfExists('public_sections');
    }
};
