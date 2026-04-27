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
    Schema::create('attendances', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->date('date');
        $table->time('time_in');
        $table->time('time_out')->nullable();
        $table->decimal('lat_in', 10, 8);
        $table->decimal('long_in', 11, 8);
        $table->enum('status', ['hadir', 'terlambat', 'alfa'])->default('hadir');
        $table->string('snapshot_image')->nullable(); // path foto jepretan
        $table->timestamps();
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
