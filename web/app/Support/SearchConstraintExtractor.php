<?php

namespace App\Support;

use App\Models\MaterialListing;
use App\Models\MaterialRequirement;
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

    public const PROMPT_VERSION = 'v2-specific-material';

    /**
     * @return array{
     *     status: 'ok'|'skipped'|'failed',
     *     constraints: array<string, array{value: mixed, strength: 'hard'|'preference'|'unknown'}>,
     *     message: string|null
     * }
     */
    public function syncListing(MaterialListing $listing): void
    {
        $listing->loadMissing('materialCategory');
        $this->syncRecord(
            $listing,
            MaterialEmbeddingText::forListingExtraction($listing),
        );
    }

    public function syncRequirement(MaterialRequirement $requirement): void
    {
        $requirement->loadMissing('materialCategory');
        $this->syncRecord(
            $requirement,
            MaterialEmbeddingText::forRequirementExtraction($requirement),
        );
    }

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

        $apiKey = trim((string) config('matching.gemini_api_key'));

        if ($apiKey === '') {
            return [
                'status' => 'skipped',
                'constraints' => $empty,
                'message' => 'Constraint extraction is unavailable. Results are ranked by semantic similarity.',
            ];
        }

        $model = (string) config('matching.gemini_model');
        $url = rtrim((string) config('matching.gemini_url'), '/').'/models/'.$model.':generateContent';

        $response = null;
        $connectionError = null;

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $response = Http::timeout((int) config('matching.gemini_timeout'))
                    ->acceptJson()
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->post($url, [
                        'systemInstruction' => [
                            'parts' => [
                                ['text' => $this->instructions()],
                            ],
                        ],
                        'contents' => [
                            [
                                'role' => 'user',
                                'parts' => [
                                    ['text' => $query],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'maxOutputTokens' => 512,
                            'responseMimeType' => 'application/json',
                            'responseSchema' => $this->responseSchema(),
                            'thinkingConfig' => [
                                'thinkingLevel' => 'MINIMAL',
                            ],
                        ],
                    ]);
                $connectionError = null;
            } catch (ConnectionException $exception) {
                $connectionError = $exception;
                $response = null;
            }

            if ($response?->successful() && ! $response->json('error')) {
                break;
            }

            $retryable = $connectionError !== null
                || in_array($response?->status(), [429, 500, 502, 503, 504], true);

            if (! $retryable || $attempt === 3) {
                break;
            }

            usleep(250000 * $attempt);
        }

        if ($connectionError !== null) {
            Log::warning('Gemini constraint extraction failed.', [
                'reason' => 'timeout_or_connection',
                'message' => $connectionError->getMessage(),
            ]);

            return $this->failed();
        }

        if ($response?->status() === 429) {
            Log::warning('Gemini constraint extraction was rate limited.');

            return $this->failed();
        }

        if (! $response?->successful() || $response->json('error')) {
            Log::warning('Gemini constraint extraction returned an error.', [
                'status' => $response?->status(),
                'message' => $response?->json('error.message'),
            ]);

            return $this->failed();
        }

        $content = $this->messageContent($response->json('candidates.0.content.parts'));
        $decoded = $this->decodeJson($content);

        if (! is_array($decoded)) {
            Log::warning('Gemini constraint extraction returned invalid JSON.');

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

    private function syncRecord(MaterialListing|MaterialRequirement $record, string $text): void
    {
        $hash = MaterialEmbeddingText::hash($text, (string) config('matching.gemini_model').'|'.self::PROMPT_VERSION);
        $apiKey = trim((string) config('matching.gemini_api_key'));

        if (
            $record->extraction_content_hash === $hash
            && $record->extraction_status === 'ok'
        ) {
            return;
        }

        if (
            $record->extraction_content_hash === $hash
            && $record->extraction_status === 'skipped'
            && $apiKey === ''
        ) {
            return;
        }

        $result = $this->extract($text);

        $record->forceFill([
            'extracted_constraints' => $result['constraints'],
            'extraction_status' => $result['status'],
            'extraction_content_hash' => $hash,
            'extracted_at' => now(),
        ])->saveQuietly();
    }

    private function instructions(): string
    {
        return 'Extract search constraints as one JSON object, not an array. Keys: material, quantity, unit, max_price, currency, price_basis, condition, location. Each value is {"value":null,"strength":"unknown"}. Extract only values explicitly stated in the query. Do not invent missing quantities, prices, units, currencies, conditions, or locations. If a field is absent, use unknown and null. material is the stated material and product type together when the query names both, such as cotton fabric, cotton yarn, cotton cutting waste, PET flakes, HDPE regrind, plastic regrind, timber offcuts, or kraft paper. Keep product-type words such as fabric, yarn, waste, fibre, cloth, canvas, offcuts, flakes, regrind, remnants, and scrap when they are stated. Do not drop the product type and return only a broad family such as cotton or plastic. Do not put packaging or form words such as rolls, sheets, bags, cones, or bales into material. Correct only obvious spelling of a stated material word, such as coton to cotton. Do not invent a material that the query does not state. quantity is the stated amount as a number. For quantity phrases such as around, about, at least, or 1000 kg, set quantity to that number and strength hard. max_price is a ceiling, not an exact price. For less than, under, below, up to, around, about, or 400, set max_price to that number and strength hard. Convert number words to numbers. Use units kg, g, ton, lb, m, m2, m3, liter, piece, roll, sheet, bag only when a unit is stated. If a price is stated and the query does not say total, set price_basis to per_unit. Set price_basis to total only when the query says total. currency is an ISO code only when stated, including rupees as PKR. Set strength to hard only when the query requires the field, or preference for words such as preferably or ideally.';
    }

    /**
     * @return array<string, mixed>
     */
    private function responseSchema(): array
    {
        $field = [
            'type' => 'OBJECT',
            'properties' => [
                'value' => ['nullable' => true],
                'strength' => [
                    'type' => 'STRING',
                    'enum' => ['hard', 'preference', 'unknown'],
                ],
            ],
            'required' => ['value', 'strength'],
        ];

        $properties = [];

        foreach (self::FIELDS as $name) {
            $properties[$name] = $field;
        }

        return [
            'type' => 'OBJECT',
            'properties' => $properties,
            'required' => self::FIELDS,
        ];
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
            } elseif (is_array($part) && ($part['thought'] ?? false) !== true && is_string($part['text'] ?? null)) {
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

        if (! is_array($decoded)) {
            return null;
        }

        if (array_is_list($decoded) && isset($decoded[0]) && is_array($decoded[0]) && ! array_is_list($decoded[0])) {
            $decoded = $decoded[0];
        }

        return array_is_list($decoded) ? null : $decoded;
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
