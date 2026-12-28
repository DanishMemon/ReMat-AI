<?php

namespace App\Support;

use App\Exceptions\EmbeddingServiceUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EmbeddingClient
{
    public function health(): bool
    {
        try {
            $response = Http::timeout((int) config('matching.timeout_seconds'))
                ->acceptJson()
                ->get(rtrim((string) config('matching.ai_url'), '/').'/health');
        } catch (ConnectionException $exception) {
            Log::warning('Embedding health check failed.', ['message' => $exception->getMessage()]);

            return false;
        }

        return $response->successful()
            && $response->json('status') === 'ok'
            && (int) $response->json('dimensions') === (int) config('matching.embedding_dimensions');
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embed(array $texts): array
    {
        if ($texts === []) {
            return [];
        }

        try {
            $response = Http::timeout((int) config('matching.timeout_seconds'))
                ->acceptJson()
                ->post(rtrim((string) config('matching.ai_url'), '/').'/embed', [
                    'texts' => array_values($texts),
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Embedding request failed.', ['message' => $exception->getMessage()]);

            throw new EmbeddingServiceUnavailableException(
                'The embedding service is unavailable.'
            );
        }

        if (! $response->successful()) {
            Log::warning('Embedding request returned an error.', [
                'status' => $response->status(),
            ]);

            throw new EmbeddingServiceUnavailableException(
                'The embedding service is unavailable.'
            );
        }

        $embeddings = $response->json('embeddings');
        $dimensions = (int) config('matching.embedding_dimensions');

        if (! is_array($embeddings) || count($embeddings) !== count($texts)) {
            throw new EmbeddingServiceUnavailableException(
                'The embedding service returned an unexpected response.'
            );
        }

        $normalized = [];

        foreach ($embeddings as $embedding) {
            if (! is_array($embedding) || count($embedding) !== $dimensions) {
                throw new EmbeddingServiceUnavailableException(
                    'The embedding service returned an unexpected vector size.'
                );
            }

            $normalized[] = array_map('floatval', array_values($embedding));
        }

        return $normalized;
    }
}
