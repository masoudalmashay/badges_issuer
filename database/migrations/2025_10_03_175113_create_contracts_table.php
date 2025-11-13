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
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();

            // Relations
            $table->foreignId('company_id')
                ->constrained('companies')
                ->nullOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->nullOnDelete();

            $table->date('start_date');
            $table->date('end_date');

            $table->enum('status', ['pending', 'active', 'expired', 'rejected'])
                ->default('pending');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
