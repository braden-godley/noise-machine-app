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
        Schema::create('noise_machine', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sound_id')->nullable()->constrained('sounds')->nullOnDelete();
            $table->boolean('is_playing')->default(false);
            $table->integer('volume')->default(50);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('noise_machine');
    }
};
