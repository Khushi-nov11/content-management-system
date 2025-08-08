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
        Schema::create('diamond_shapes', function (Blueprint $table) {
            $table->id();
            // Icon
            $table->foreignId('diamond_icon_section_id')->constrained()->onDelete('cascade');
            $table->text('icon_image')->nullable();
            $table->string('icon_title')->nullable();
            $table->string('icon_url')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diamond_shapes');
    }
};
