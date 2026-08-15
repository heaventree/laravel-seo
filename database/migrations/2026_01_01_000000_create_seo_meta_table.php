<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_meta', function (Blueprint $table): void {
            $table->id();
            $table->morphs('seoable');

            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('focus_keyword')->nullable();
            $table->string('canonical', 2048)->nullable();

            // Nullable rather than defaulted: a stored NULL means "inherit",
            // which is different from an explicit false.
            $table->boolean('noindex')->nullable();
            $table->boolean('nofollow')->nullable();

            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image', 2048)->nullable();

            $table->string('twitter_title')->nullable();
            $table->text('twitter_description')->nullable();
            $table->string('twitter_image', 2048)->nullable();

            $table->json('schema')->nullable();

            $table->timestamps();

            // One row per record. morphs() already indexes the pair for
            // lookups; this additionally enforces the invariant.
            $table->unique(['seoable_type', 'seoable_id'], 'seo_meta_seoable_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
    }
};
