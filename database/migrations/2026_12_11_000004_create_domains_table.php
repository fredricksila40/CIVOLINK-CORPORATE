<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('domain')->unique();     // civolink.co.ke
            $table->string('label');                // corporate site
            $table->string('state')->default('planned'); // operational|planned|future
            $table->string('status')->default('draft');
            $table->string('visibility')->default('public');
            $table->text('internal_note')->nullable();
            $table->integer('sort')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'visibility', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domains');
    }
};
