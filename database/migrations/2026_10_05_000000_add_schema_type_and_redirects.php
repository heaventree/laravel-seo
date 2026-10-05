<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_meta', function (Blueprint $table): void {
            // The existing 'schema' json column becomes schema_data (the
            // builder's input); schema_type picks which registered
            // SchemaType builds it. Kept as a separate column rather than
            // repurposing 'schema' for the key, so a record can still
            // carry type-free raw JSON-LD if a host app wants that escape
            // hatch -- resolved in SeoData/HtmlRenderer: schema_type wins
            // when present, 'schema' is used as-is otherwise.
            $table->string('schema_type')->nullable()->after('schema');
        });

        Schema::create('heaventree_seo_redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('from_path', 2048);
            $table->string('to_url', 2048);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('enabled')->default(true);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index('from_path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('heaventree_seo_redirects');
        Schema::table('seo_meta', function (Blueprint $table): void {
            $table->dropColumn('schema_type');
        });
    }
};
