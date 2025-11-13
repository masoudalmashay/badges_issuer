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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();

            // Relations
            $table->foreignId('nationality_id')
                ->constrained('nationalities')
                ->nullOnDelete();
            $table->foreignId('data_entry_point_id')
                ->constrained('data_entry_points')
                ->nullOnDelete();
            $table->foreignId('previous_data_entry_point_id')
                ->nullable()
                ->constrained('data_entry_points')
                ->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->nullOnDelete();

            // Legal Information
            $table->string('registration_number');
            $table->unique('registration_number')->whereNull('deleted_at');
            $table->string('name_en');
            $table->string('name_ar');

            // Addresses and Branches
            $table->text('branches')->nullable();
            $table->text('projects')->nullable();
            $table->text('address')->nullable();
            $table->double('price')->nullable();

            $table->enum('status', ['pending', 'active', 'inactive', 'expired', 'rejected'])
                ->default('pending');

            // Indicates if the company is forcibly set to inactive, overriding other status conditions
            $table->boolean('force_inactive')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
