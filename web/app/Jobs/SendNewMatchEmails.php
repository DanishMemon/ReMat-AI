<?php

namespace App\Jobs;

use App\Mail\NewMaterialMatchMail;
use App\Models\MaterialMatch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendNewMatchEmails implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $matchId,
    ) {}

    public function handle(): void
    {
        $claimed = MaterialMatch::query()
            ->whereKey($this->matchId)
            ->whereNull('notified_at')
            ->update(['notified_at' => now()]);

        if ($claimed !== 1) {
            return;
        }

        $match = MaterialMatch::query()
            ->with([
                'materialListing.businessProfile.user',
                'materialRequirement.businessProfile.user',
            ])
            ->find($this->matchId);

        if (! $match) {
            return;
        }

        $emails = array_values(array_unique(array_filter([
            $match->materialListing?->businessProfile?->user?->email,
            $match->materialRequirement?->businessProfile?->user?->email,
        ])));

        foreach ($emails as $email) {
            Mail::to($email)->send(new NewMaterialMatchMail($match));
        }
    }
}
