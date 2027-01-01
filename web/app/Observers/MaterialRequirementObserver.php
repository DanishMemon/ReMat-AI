<?php

namespace App\Observers;

use App\Jobs\MatchMaterialRecord;
use App\Models\MaterialRequirement;
use Illuminate\Support\Facades\Log;

class MaterialRequirementObserver
{
    public function saved(MaterialRequirement $requirement): void
    {
        if ($requirement->status !== 'active') {
            return;
        }

        try {
            MatchMaterialRecord::dispatch('requirement', $requirement->id);
        } catch (\Throwable $exception) {
            Log::warning('Automatic requirement matching could not be queued.', [
                'requirement_id' => $requirement->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
