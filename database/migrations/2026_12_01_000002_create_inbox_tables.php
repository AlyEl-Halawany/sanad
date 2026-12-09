<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 24)->unique();
            $table->string('subject');
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 16);
            $table->string('status', 16)->default('open');
            $table->string('priority', 16)->default('normal');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('sla_policy_id')->nullable()->constrained()->nullOnDelete();
            $table->string('locale', 5)->default('ar');
            $table->timestamp('first_message_at')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('last_inbound_at')->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('snoozed_until')->nullable();
            $table->timestamp('sla_first_response_due_at')->nullable();
            $table->timestamp('sla_resolution_due_at')->nullable();
            $table->timestamp('first_response_breached_at')->nullable();
            $table->timestamp('resolution_breached_at')->nullable();
            $table->unsignedInteger('reopened_count')->default(0);
            $table->timestamps();

            $table->index(['status', 'last_message_at']);
            $table->index(['assignee_id', 'status']);
            $table->index('sla_first_response_due_at');
            $table->index('sla_resolution_due_at');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 16);
            $table->string('author_type', 16);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('body');
            $table->string('channel', 16);
            $table->string('external_id')->nullable();
            $table->string('message_id_header')->nullable();
            $table->string('in_reply_to_header')->nullable();
            $table->text('references_header')->nullable();
            $table->json('attachments')->nullable();
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->unique(['channel', 'external_id']);
            $table->index(['conversation_id', 'sent_at']);
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('color', 7)->default('#8a7f72');
            $table->timestamps();
        });

        Schema::create('conversation_tag', function (Blueprint $table) {
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['conversation_id', 'tag_id']);
        });

        Schema::create('canned_replies', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('shortcut', 32)->unique();
            $table->text('body_ar');
            $table->text('body_en')->nullable();
            $table->string('category')->nullable();
            $table->unsignedInteger('usage_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sla_escalations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 24);
            $table->timestamp('due_at');
            $table->timestamp('breached_at');
            $table->unsignedInteger('minutes_late');
            $table->foreignId('escalated_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sla_escalations');
        Schema::dropIfExists('canned_replies');
        Schema::dropIfExists('conversation_tag');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
    }
};
