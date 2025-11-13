<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_item_prices', function (Blueprint $table) {
            $table->id();
            $table->string('item_type'); // 'employee_badge', 'entry_user_badge', 'company_contract' etc
            $table->string('action_type'); // 'new', 'renew', 'lost', 'replacement'
            $table->unsignedInteger('period_months')->nullable(); // duration in months
            $table->decimal('price', 10, 2);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_item_prices');
    }
};
