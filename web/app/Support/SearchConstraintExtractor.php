<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SearchConstraintExtractor
{
    /**
     * @var list<string>
     */
    public const FIELDS = [
        'material',
        'quantity',
        'unit',
        'max_price',
        'currency',
        'price_basis',
        'condition',
        'location',
    ];

    /**
     * @return array{
     *     status: 'ok'|'skipped'|'failed',
     *     constraints: array<string, array{value: mixed, strength: 'hard'|'preference'|'unknown'}>,
     *     message: string|null
     * }
     */
    public function extract(string $query): array
    {
        $query = trim($query);
        $empty = $this->emptyConstraints();

        if ($query === '') {
            return [
                'status' => 'skipped',
                'constraints' => $empty,
                'message' => null,
            ];
        }

        $apiKey = trim((string) config('matching.openrouter_api_key'));

        if ($apiKey === '') {
            return [
                'status' => 'skipped',
                'constraints' => $empty,
                'message' => 'Constraint extraction is unavailable. Results are ranked by semantic similarity.',
            ];
        }

        try {
            $response = Http::timeout((int) config('matching.openrouter_timeout'))
                ->acceptJson()
                ->withToken($apiKey)
                ->post((string) config('matching.openrouter_url'), [
                    'model' => (string) config('matching.openrouter_model'),
                    'temperature' => 0,
                    'max_tokens' => 280,
                    'reasoning' => ['effort' => 'none'],
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => $this->instructions(),
                        ],
                        [
                            'role' => 'user',
                            'content' => $query,
                        ],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('OpenRouter constraint extraction failed.', [
                'reason' => 'timeout_or_connection',
                'message' => $exception->getMessage(),
            ]);

            return $this->failed();
        }

        if ($response->status() === 429) {
            Log::warning('OpenRouter constraint extraction was rate limited.');

            return $this->failed();
        }

        if (! $response->successful() || $response->json('error')) {
            Log::warning('OpenRouter constraint extraction returned an error.', [
                'status' => $response->status(),
            ]);

            return $this->failed();
        }

        $content = $this->messageContent($response->json('choices.0.message.content'));
        $decoded = $this->decodeJson($content);

        if (! is_array($decoded)) {
            Log::warning('OpenRouter constraint extraction returned invalid JSON.');

            return $this->failed();
        }

        return [
            'status' => 'ok',
            'constraints' => $this->validate($decoded),
            'message' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, array{value: mixed, strength: 'hard'|'preference'|'unknown'}>
     */
    public function validate(array $payload): array
    {
        $constraints = $this->emptyConstraints();

        foreach (self::FIELDS as $field) {
            $raw = $payload[$field] ?? null;

            if (! is_array($raw)) {
                continue;
            }

            $strength = $raw['strength'] ?? 'unknown';

            if (! in_array($strength, ['hard', 'preference', 'unknown'], true)) {
                continue;
            }

            $value = $this->normalizeValue($field, $raw['value'] ?? null);

            if ($strength === 'unknown' || $value === null) {
                continue;
            }

            $constraints[$field] = [
                'value' => $value,
                'strength' => $strength,
            ];
        }

        return $constraints;
    }

    private function instructions(): string
    {
        return 'Extract search constraints as compact JSON. Keys: material, quantity, unit, max_price, currency, price_basis, condition, location. Each value is {"value":null,"strength":"unknown"}. Set strength to hard only when the query requires it, or preference for words such as preferably or ideally. Convert number words to numbers. Use units kg, g, ton, lb, m, m2, m3, liter, piece, roll, sheet, bag. price_basis is per_unit or total only when stated. currency is an ISO code only when stated, including rupees as PKR. Do not invent missing values. If ambiguous, use unknown and null.';
    }

    /**
     * @return array{status: 'failed', constraints: array<string, array{value: null, strength: 'unknown'}>, message: string}
     */
    private function failed(): array
    {
        return [
            'status' => 'failed',
            'constraints' => $this->emptyConstraints(),
            'message' => 'Constraint extraction is unavailable. Results are ranked by semantic similarity.',
        ];
    }

    /**
     * @return array<string, array{value: null, strength: 'unknown'}>
     */
    private function emptyConstraints(): array
    {
        $constraints = [];

        foreach (self::FIELDS as $field) {
            $constraints[$field] = [
                'value' => null,
                'strength' => 'unknown',
            ];
        }

        return $constraints;
    }

    private function messageContent(mixed $content): string
    {
        if (is_string($content)) {
            return $content;
        }

        if (! is_array($content)) {
            return '';
        }

        $parts = [];

        foreach ($content as $part) {
            if (is_string($part)) {
                $parts[] = $part;
            } elseif (is_array($part) && is_string($part['text'] ?? null)) {
                $parts[] = $part['text'];
            }
        }

        return implode("\n", $parts);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJson(string $content): ?array
    {
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $content) ?? $content;
        $decoded = json_decode(trim($content), true);

        return is_array($decoded) ? $decoded : null;
    }

    private function normalizeValue(string $field, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($field) {
            'quantity' => $this->positiveNumber($value),
            'max_price' => $this->nonNegativeNumber($value),
            'unit' => $this->unit($value),
            'currency' => $this->currency($value),
            'price_basis' => $this->priceBasis($value),
            'material', 'condition', 'location' => $this->text($value),
            default => null,
        };
    }

    private function positiveNumber(mixed $value): ?float
    {
        if (! is_numeric($value) || (float) $value <= 0) {
            return null;
        }

        return (float) $value;
    }

    private function nonNegativeNumber(mixed $value): ?float
    {
        if (! is_numeric($value) || (float) $value < 0) {
            return null;
        }

        return (float) $value;
    }

    private function unit(mixed $value): ?string
    {
        $unit = strtolower(trim((string) $value));
        $aliases = [
            'kilo' => 'kg',
            'kilos' => 'kg',
            'kilogram' => 'kg',
            'kilograms' => 'kg',
            'gram' => 'g',
            'grams' => 'g',
            'tonne' => 'ton',
            'tonnes' => 'ton',
            'tons' => 'ton',
            'pound' => 'lb',
            'pounds' => 'lb',
            'metre' => 'm',
            'meter' => 'm',
            'meters' => 'm',
            'metres' => 'm',
            'litre' => 'liter',
            'litres' => 'liter',
            'liters' => 'liter',
            'pieces' => 'piece',
            'rolls' => 'roll',
            'sheets' => 'sheet',
            'bags' => 'bag',
        ];
        $unit = $aliases[$unit] ?? $unit;

        return array_key_exists($unit, MaterialMatchCompatibility::UNIT_CONVERSIONS) ? $unit : null;
    }

    private function currency(mixed $value): ?string
    {
        $currency = strtolower(trim((string) $value));
        $aliases = [
            'rs' => 'PKR',
            'rupee' => 'PKR',
            'rupees' => 'PKR',
            'pkr' => 'PKR',
            'usd' => 'USD',
            'dollar' => 'USD',
            'dollars' => 'USD',
        ];

        if (isset($aliases[$currency])) {
            return $aliases[$currency];
        }

        $currency = strtoupper($currency);

        return preg_match('/^[A-Z]{3}$/', $currency) === 1 ? $currency : null;
    }

    private function priceBasis(mixed $value): ?string
    {
        $basis = strtolower(str_replace([' ', '-'], '_', trim((string) $value)));

        return in_array($basis, ['per_unit', 'total'], true) ? $basis : null;
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : mb_substr($text, 0, 120);
    }
}
