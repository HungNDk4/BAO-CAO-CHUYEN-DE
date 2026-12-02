<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Create bookable sessions and their reservations. */
    public function up(): void
    {
        Schema::create('maison_slots', function (Blueprint $table) {
            $table->id();
            $table->string('salon', 10);
            $table->dateTime('starts_at');
            $table->unsignedSmallInteger('capacity');
            $table->unique(['salon', 'starts_at']);
        });
        Schema::create('maison_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slot_id')->constrained('maison_slots')->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->string('email', 160)->nullable();
            $table->string('mood', 500)->nullable();
            $table->string('status', 12)->default('pending');
            $table->timestamps();
            $table->index(['slot_id', 'phone']);
        });
    }

    /** Remove reservation data before its parent sessions. */
    public function down(): void
    {
        Schema::dropIfExists('maison_bookings');
        Schema::dropIfExists('maison_slots');
    }
};
