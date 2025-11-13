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
        Schema::create('entry_user_badges', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('work_locations');
            $table->string('job_title');
            $table->string('photo');
            $table->string('badge_number')->unique();
            $table->string('qr_code')->unique();
            $table->date('issue_date');
            $table->date('expiry_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entry_user_badges');
    }
};
