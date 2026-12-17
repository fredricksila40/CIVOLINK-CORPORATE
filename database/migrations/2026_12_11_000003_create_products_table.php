<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('anchor')->nullable();          // in-page anchor on /services, e.g. civoli-wifi
            $table->string('stage')->default('planned');   // operational|in_development|planned|future_concept
            $table->string('summary');
            $table->text('description')->nullable();
            $table->string('availability')->nullable();   // availability statement for status tables
            $table->json('detail')->nullable();           // structured detail block for the services page
            $table->boolean('show_in_footer')->default(false);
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
        Schema::dropIfExists('products');
    }
};
