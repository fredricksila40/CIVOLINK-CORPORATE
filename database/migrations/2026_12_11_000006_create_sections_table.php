<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->string('key');                   // stable identifier within the page
            $table->string('type');                  // hero|prose|cards|list|table|notice|cta|mission|registration|products|domains|contact_form_intro
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->json('data')->nullable();        // structured fields per type
            $table->string('status')->default('draft');
            $table->string('visibility')->default('public');
            $table->integer('sort_order')->default(0);
            $table->text('internal_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['page_id', 'key']);
            $table->index(['page_id', 'status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};
