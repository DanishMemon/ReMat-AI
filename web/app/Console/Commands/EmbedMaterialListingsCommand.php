<?php

namespace App\Console\Commands;

use App\Support\ListingEmbedder;
use Illuminate\Console\Command;

class EmbedMaterialListingsCommand extends Command
{
    protected $signature = 'listings:embed {--force : Regenerate embeddings even when the searchable text is unchanged}';

    protected $description = 'Generate and persist MiniLM embeddings for material listings.';

    public function handle(ListingEmbedder $embedder): int
    {
        $metrics = $embedder->backfill((bool) $this->option('force'));

        $this->info('Listing embeddings backfill finished.');
        $this->line('Examined: '.$metrics['examined']);
        $this->line('Updated: '.$metrics['updated']);
        $this->line('Skipped: '.$metrics['skipped']);
        $this->line('Failed: '.$metrics['failed']);

        return $metrics['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
