<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();        // home | about | services | platforms | technology | contact | privacy-policy | terms
            $table->string('name');
            $table->string('path');                  // canonical path, e.g. /about
            $table->string('nav_label')->nullable(); // null = not in navigation
            $table->integer('nav_sort')->default(0);
            $table->string('meta_title');
            $table->text('meta_description');
            $table->string('status')->default('draft');
            $table->string('visibility')->default('public');
            $table->text('internal_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
