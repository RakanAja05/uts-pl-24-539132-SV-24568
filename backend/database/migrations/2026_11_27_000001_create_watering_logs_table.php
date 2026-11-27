<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('watering_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_id')->constrained('plants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('watered_on');
            $table->unsignedSmallInteger('amount_ml');
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['plant_id', 'watered_on'], 'watering_logs_plant_date_unique');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE watering_logs ADD CONSTRAINT chk_watering_amount_ml CHECK (amount_ml >= 50 AND amount_ml <= 5000)'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('watering_logs');
    }
};
