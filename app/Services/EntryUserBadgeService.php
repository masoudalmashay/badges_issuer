<?php

namespace App\Services;

use App\Models\EntryUserBadge;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EntryUserBadgeService
{
    /**
     * Create a new badge.
     */
    public function createBadge(array $data): EntryUserBadge
    {
        return DB::transaction(function () use ($data) {
            return EntryUserBadge::create([
                'name' => $data['name'],
                'work_locations' => $data['work_locations'],
                'job_title' => $data['job_title'],
                'photo' => $data['photo'],
                'badge_number' => $data['badge_number'] ?? $this->generateBadgeNumber(),
                'qr_code' => $data['qr_code'] ?? $this->generateQrCode(),
                'issue_date' => $data['issue_date'],
                'expiry_date' => $data['expiry_date'],
                'created_by' => $data['created_by'] ?? null,
            ]);
        });
    }

    /**
     * Update an existing badge.
     */
    public function updateBadge(EntryUserBadge $badge, array $data): EntryUserBadge
    {
        $badge->update([
            'name' => $data['name'] ?? $badge->name,
            'work_locations' => $data['work_locations'] ?? $badge->work_locations,
            'job_title' => $data['job_title'] ?? $badge->job_title,
            'photo' => $data['photo'] ?? $badge->photo,
            'issue_date' => $data['issue_date'] ?? $badge->issue_date,
            'expiry_date' => $data['expiry_date'] ?? $badge->expiry_date,
        ]);

        return $badge;
    }

    /**
     * Delete a badge.
     */
    public function deleteBadge(EntryUserBadge $badge): bool
    {
        return $badge->delete();
    }

    /**
     * Generate a unique badge number.
     */
    protected function generateBadgeNumber(): string
    {
        $year = date('y'); // last two digits of the year, e.g., "25"
        $prefix = 'E';

        do {
            // Generate a random 6-digit number
            $randomNumber = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // Combine prefix, year, and number
            $badgeNumber = "{$prefix}{$year}-{$randomNumber}";

            // Check if the badge number already exists
            $exists = EntryUserBadge::where('badge_number', $badgeNumber)->exists();
        } while ($exists);

        return $badgeNumber;
    }

    /**
     * Generate a unique QR code string.
     */
    protected function generateQrCode(): string
    {
        do {
            $code = Str::uuid()->toString();
        } while (EntryUserBadge::where('qr_code', $code)->exists());

        return $code;
    }
}
