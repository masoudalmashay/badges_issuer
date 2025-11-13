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
        Schema::create('badge_events', function (Blueprint $table) {
            $table->id();

            // Relations
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->nullOnDelete();

            // Event details
            $table->enum('event_type', ['issued', 'renewed', 'resubmitted', 'lost', 'expired', 'revoked']);
            $table->text('reason')->nullable();

            // Timestamp
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('badge_events');
    }
};
