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
        Schema::create('company_transfers', function (Blueprint $table) {
            $table->id();
            // Relations
            $table->foreignId('company_id')->constrained('companies')->nullOnDelete();
            $table->foreignId('from_point_id')->constrained('data_entry_points')->nullOnDelete();
            $table->foreignId('to_point_id')->constrained('data_entry_points')->nullOnDelete();
            $table->foreignId('moved_by')->constrained('users')->nullOnDelete();

            $table->text('reason')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_transfers');
    }
};
