<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_user_id')->constrained('users')->nullOnDelete();

            // who approved (admin)
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();

            // Related entity
            $table->morphs('target'); // can be Badge, CompanyContract, etc

            // Define what kind of item
            $table->string('item_type'); // 'employee_badge', 'company_contract', etc
            $table->string('action_type'); // 'new', 'renew', 'lost', etc
            $table->integer('duration_months'); // e.g. 3, 6, 12

            // Money
            $table->decimal('price', 10, 2);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            // Dates
            $table->date('entry_date');    // when user entered the transaction
            $table->date('approval_date')->nullable(); // when admin approved/rejected

            $table->boolean('refunded')->default(false);
            $table->date('refund_date')->nullable();

            $table->timestamp('locked_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
