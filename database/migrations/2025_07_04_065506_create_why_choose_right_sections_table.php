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
        Schema::create('why_choose_right_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('why_choose_section_id')->constrained()->onDelete('cascade');
            $table->string('section_title')->nullable();
            $table->string('title')->nullable();
            $table->text('file')->nullable();
            $table->string('file_type')->nullable();
            $table->string('subtitle')->nullable();
            $table->text('description')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('why_choose_right_sections');
    }
};
