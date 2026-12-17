<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('path');                  // relative to public/, e.g. assets/logos/CIVOLINK_Mark.png
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('alt')->default('');
            $table->string('caption')->nullable();
            $table->boolean('is_upload')->default(false); // false = pre-existing brand asset
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
