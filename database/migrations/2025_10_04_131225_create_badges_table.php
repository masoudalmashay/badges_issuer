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
        Schema::create('badges', function (Blueprint $table) {
            $table->id();

            // Relations
            $table->foreignId('employee_id')->constrained()->nullOnDelete();
            $table->foreignId('data_entry_point_id')->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->nullOnDelete();

            // Badge identifiers
            $table->string('badge_number')->unique();  // Permanent ID for employee
            $table->uuid('qr_code')->unique();         // Dynamic, new each issuance

            // Snapshot of employee details at issuance (JSON for archival)
            $table->json('employee_snapshot');

            // Dates
            $table->date('issue_date');
            $table->date('expiry_date');

            // Status
            $table->enum('status', [
                'pending',
                'active',
                'inactive',
                'expired',
                'lost',
                'revoked',
            ])->default('pending');

            // Other details
            $table->string('current_workplace')->nullable();

            // System fields
            $table->timestamps();
            $table->softDeletes(); // deleted_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('badges');
    }
};
