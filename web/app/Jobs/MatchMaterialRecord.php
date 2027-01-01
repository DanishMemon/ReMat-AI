<?php

namespace App\Jobs;

use App\Exceptions\MatchingServiceUnavailableException;
use App\Models\MaterialListing;
use App\Models\MaterialRequirement;
use App\Support\MatchGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class MatchMaterialRecord implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $recordType,
        public readonly int $recordId,
    ) {}

    public function handle(MatchGenerator $generator): void
    {
        try {
            if ($this->recordType === 'listing') {
                $listing = MaterialListing::query()->with('businessProfile')->find($this->recordId);

                if (! $listing || $listing->status !== 'active' || ! $listing->businessProfile) {
                    return;
                }

                $generator->generateForBusiness($listing->businessProfile, $listing->id, null);

                return;
            }

            $requirement = MaterialRequirement::query()->with('businessProfile')->find($this->recordId);

            if (! $requirement || $requirement->status !== 'active' || ! $requirement->businessProfile) {
                return;
            }

            $generator->generateForBusiness($requirement->businessProfile, null, $requirement->id);
        } catch (MatchingServiceUnavailableException $exception) {
            if (str_contains($exception->getMessage(), 'already in progress')) {
                throw $exception;
            }

            Log::warning('Automatic matching was skipped.', [
                'record_type' => $this->recordType,
                'record_id' => $this->recordId,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
