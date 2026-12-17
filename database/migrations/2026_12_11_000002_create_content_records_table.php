<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_records', function (Blueprint $table) {
            $table->id();
            $table->string('group');              // identity | registration | contact | footer | disclosure | brand
            $table->string('key');
            $table->string('label');
            $table->text('value')->nullable();
            $table->string('value_type')->default('text'); // text|textarea|email|url|phone|boolean|json
            $table->string('status')->default('draft');    // draft|review|approved|published
            $table->string('visibility')->default('public'); // public|internal
            $table->text('internal_note')->nullable();      // never rendered publicly
            $table->integer('sort')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['group', 'key']);
            $table->index(['group', 'status', 'visibility']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_records');
    }
};
