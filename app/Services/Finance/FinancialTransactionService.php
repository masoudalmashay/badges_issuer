<?php

namespace App\Services\Finance;

use App\Enums\FinancialActionType;
use App\Enums\FinancialItemType;
use App\Enums\FinancialTransactionStatus;
use App\Models\FinancialTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialTransactionService
{
    /**
     * Create a new financial transaction (pending)
     */
    public function createTransaction(array $data): FinancialTransaction
    {
        return FinancialTransaction::create([
            'entry_user_id' => $data['entry_user_id'],
            'target_type' => $data['target_type'],   // e.g. Badge::class
            'target_id' => $data['target_id'],
            'item_type' => $data['item_type'] instanceof FinancialItemType ? $data['item_type']->value : $data['item_type'],
            'action_type' => $data['action_type'] instanceof FinancialActionType ? $data['action_type']->value : $data['action_type'],
            'duration_months' => $data['duration_months'],
            'price' => $data['price'],
            'entry_date' => $data['entry_date'] ?? Carbon::today()->toDateString(),
        ]);
    }

    /**
     * Approve a financial transaction.
     * If the entry_date belongs to a locked month, create a correction record.
     */
    public function approveTransaction(FinancialTransaction $transaction, int $adminId): FinancialTransaction
    {
        return DB::transaction(function () use ($transaction, $adminId) {
            if ($this->isMonthLocked($transaction->entry_date)) {
                // Create correction in current month
                return $this->createCorrection($transaction, $adminId);
            }

            $transaction->update([
                'status' => FinancialTransactionStatus::Approved->value,
                'approved_by' => $adminId,
                'approval_date' => Carbon::today()->toDateString(),
            ]);

            return $transaction;
        });
    }

    /**
     * Reject a financial transaction.
     * If the month is locked, create a refund record instead of direct change.
     */
    public function rejectTransaction(FinancialTransaction $transaction, int $adminId): FinancialTransaction
    {
        return DB::transaction(function () use ($transaction, $adminId) {
            if ($this->isMonthLocked($transaction->entry_date)) {
                return $this->createRefund($transaction, $adminId);
            }

            $transaction->update([
                'status' => FinancialTransactionStatus::Rejected->value,
                'approved_by' => $adminId,
                'approval_date' => Carbon::today()->toDateString(),
            ]);

            return $transaction;
        });
    }

    /**
     * Lock all transactions of a given month (e.g., after report is finalized)
     */
    public function lockMonth(Carbon $month): void
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        FinancialTransaction::whereBetween('entry_date', [$start, $end])
            ->whereNull('locked_at')
            ->update(['locked_at' => Carbon::today()]);
    }

    /**
     * Determine if a transaction's month is locked
     */
    protected function isMonthLocked(string $entryDate): bool
    {
        $monthStart = Carbon::parse($entryDate)->startOfMonth();

        return FinancialTransaction::whereBetween('entry_date', [$monthStart, $monthStart->copy()->endOfMonth()])
            ->whereNotNull('locked_at')
            ->exists();
    }

    /**
     * Create a correction record for a late approval
     */
    protected function createCorrection(FinancialTransaction $original, int $adminId): FinancialTransaction
    {
        return FinancialTransaction::create([
            'entry_user_id' => $original->entry_user_id,
            'approved_by' => $adminId,
            'target_type' => $original->target_type,
            'target_id' => $original->target_id,
            'item_type' => $original->item_type,
            'action_type' => $original->action_type,
            'duration_months' => $original->duration_months,
            'price' => $original->price,
            'status' => FinancialTransactionStatus::Approved->value,
            'entry_date' => Carbon::today()->toDateString(),  // current month
            'approval_date' => Carbon::today()->toDateString(),
        ]);
    }

    /**
     * Create a refund transaction for a rejected item from a locked month
     */
    protected function createRefund(FinancialTransaction $original, int $adminId): FinancialTransaction
    {
        return FinancialTransaction::create([
            'entry_user_id' => $original->entry_user_id,
            'approved_by' => $adminId,
            'target_type' => $original->target_type,
            'target_id' => $original->target_id,
            'item_type' => $original->item_type,
            'action_type' => $original->action_type,
            'duration_months' => $original->duration_months,
            'price' => -$original->price,  // negative value = refund
            'status' => FinancialTransactionStatus::Approved->value,
            'refunded' => true,
            'refund_date' => Carbon::today()->toDateString(),
            'entry_date' => Carbon::today()->toDateString(),
            'approval_date' => Carbon::today()->toDateString(),
        ]);
    }
}
