<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cms_sub_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cms_modules_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('slug', 191)->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cms_sub_modules');
    }
};
