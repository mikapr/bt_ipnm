<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('mode', 16)->default('individual');
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->jsonb('working_hours');
            $table->timestamps();
        });

        Schema::create('slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->unsignedSmallInteger('capacity');
            $table->timestamps();
            $table->unique(['admin_id', 'starts_at']);
            $table->index('starts_at');
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 16)->default('booked');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'status']);
            $table->index(['slot_id', 'status']);
        });

        DB::statement('CREATE UNIQUE INDEX one_active_appointment_per_client_slot ON appointments (slot_id, client_id) WHERE status = \'booked\'');
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('slots');
        Schema::dropIfExists('schedules');
    }
};
