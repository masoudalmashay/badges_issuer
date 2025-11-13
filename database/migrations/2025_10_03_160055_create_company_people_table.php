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
        Schema::create('company_people', function (Blueprint $table) {
            $table->id();

            // Relations
            $table->foreignId('created_by')
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('company_id')
                ->constrained('companies')
                ->nullOnDelete();
            $table->foreignId('nationality_id')
                ->constrained('nationalities')
                ->nullOnDelete();

            // Personal Info
            $table->string('name');
            $table->date('birth_date')->nullable();
            $table->string('birth_place')->nullable();
            $table->string('national_id')->nullable();
            $table->string('passport_number');
            $table->unique(['company_id', 'passport_number'], 'company_passport_unique');
            $table->enum('marital_status', ['single', 'married', 'divorced', 'widowed'])->nullable();

            // Work
            $table->string('current_workplace')->nullable();
            $table->date('start_date')->nullable();
            $table->string('previous_workplace')->nullable();

            // Education
            $table->string('education')->nullable();
            $table->date('graduation_date')->nullable();
            $table->string('graduation_place')->nullable();

            // Addresses and Contacts
            $table->string('residence_address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();

            // $table->json('roles');
            $table->enum('status', ['active', 'inactive', 'pending'])->default('pending');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_people');
    }
};
