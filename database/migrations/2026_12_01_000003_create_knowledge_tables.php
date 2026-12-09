<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kb_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('kb_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('kb_categories')->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('locale', 5)->default('ar');
            $table->string('title');
            $table->string('summary')->nullable();
            $table->longText('body');
            $table->string('status', 16)->default('draft');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('chunk_count')->default(0);
            $table->timestamp('indexed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'locale']);
        });

        Schema::create('kb_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('kb_articles')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->text('content');
            $table->text('content_normalized');
            $table->unsignedInteger('token_count')->default(0);
            $table->longText('embedding')->nullable();
            $table->unsignedInteger('embedding_dim')->nullable();
            $table->string('checksum', 64);
            $table->timestamps();

            $table->unique(['article_id', 'position']);
            $table->index('checksum');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE kb_chunks ADD FULLTEXT kb_chunks_content_fulltext (content_normalized)');
        }

        Schema::create('reply_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('body');
            $table->string('provider', 32);
            $table->string('model', 64);
            $table->boolean('grounded')->default(false);
            $table->float('top_score')->nullable();
            $table->json('citations')->nullable();
            $table->string('feedback', 16)->nullable();
            $table->string('feedback_note')->nullable();
            $table->timestamp('feedback_at')->nullable();
            $table->unsignedInteger('latency_ms')->default(0);
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
        });

        Schema::create('evaluation_runs', function (Blueprint $table) {
            $table->id();
            $table->string('dataset');
            $table->unsignedInteger('k');
            $table->unsignedInteger('question_count');
            $table->float('recall_at_k');
            $table->float('mrr');
            $table->float('citation_precision');
            $table->json('details')->nullable();
            $table->timestamp('ran_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_runs');
        Schema::dropIfExists('reply_drafts');
        Schema::dropIfExists('kb_chunks');
        Schema::dropIfExists('kb_articles');
        Schema::dropIfExists('kb_categories');
    }
};
