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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            // Relations
            $table->foreignId('company_id')->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->nullOnDelete();

            // Identity
            $table->string('name');
            $table->date('birth_date');
            $table->string('birth_place')->nullable();
            $table->foreignId('nationality_id')
                ->constrained('nationalities')
                ->nullOnDelete();

            // Personal details
            $table->enum('marital_status', ['single', 'married', 'divorced', 'widowed'])->nullable();
            $table->enum('religion', ['none', 'christianity', 'islam', 'hinduism', 'buddhism', 'sikhism', 'judaism'])->nullable();
            $table->string('job_title');
            $table->enum('education_level', ['none', 'intermediate_diploma', 'high_diploma', 'bachelor', 'master', 'phd', 'higher_education'])->nullable();

            // Passport
            $table->string('passport_number', 50);
            $table->unique('passport_number')->whereNull('deleted_at'); // Unique among active records
            $table->date('passport_issue_date');
            $table->date('passport_expiry_date');
            $table->string('passport_issue_place')->nullable();

            // Addresses & phones
            $table->string('foreign_address')->nullable();
            $table->string('foreign_phone', 50)->nullable();
            $table->string('local_address')->nullable();
            $table->string('local_phone', 50)->nullable();

            // Visa
            $table->date('entry_date');
            $table->string('visa_number', 50);
            $table->string('visa_type', 100);
            $table->string('visa_issue_place')->nullable();
            $table->date('visa_expiry_date');

            // Media
            $table->string('photo'); // path to employee photo

            // System fields
            $table->enum('status', ['pending', 'active', 'inactive', 'revoked'])->default('pending');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
