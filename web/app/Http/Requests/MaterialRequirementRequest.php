<?php

namespace App\Http\Requests;

use App\Models\MaterialRequirement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MaterialRequirementRequest extends FormRequest
{
    public const CONDITIONS = ['New', 'Like new', 'Good', 'Fair', 'Salvage', 'Mixed'];

    public function authorize(): bool
    {
        return $this->user()?->hasRole('business') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $neededByRules = ['nullable', 'date'];

        if ($this->isMethod('post')) {
            $neededByRules[] = 'after_or_equal:today';
        } else {
            $requirement = $this->route('materialRequirement');
            $existingNeededBy = $requirement instanceof MaterialRequirement
                ? optional($requirement->needed_by)?->toDateString()
                : null;

            $neededByRules[] = function (string $attribute, mixed $value, \Closure $fail) use ($existingNeededBy): void {
                if (! filled($value)) {
                    return;
                }

                $date = substr((string) $value, 0, 10);

                if ($existingNeededBy !== null && $date === $existingNeededBy) {
                    return;
                }

                if ($date < now()->toDateString()) {
                    $fail('The needed-by date must be today or a future date.');
                }
            };
        }

        return [
            'material_category_id' => ['nullable', 'integer', 'exists:material_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'material_name' => ['required', 'string', 'max:150'],
            'required_properties' => ['nullable', 'array'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit' => ['required', 'string', 'max:20'],
            'max_price_per_unit' => ['nullable', 'numeric', 'gte:0'],
            'currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'acceptable_conditions' => ['nullable', 'array'],
            'acceptable_conditions.*' => ['string', Rule::in(self::CONDITIONS)],
            'exchange_accepted' => ['nullable', 'boolean'],
            'city' => ['required', 'string', 'max:100', Rule::in(MaterialListingRequest::CITIES)],
            'country_code' => ['nullable', 'string', 'size:2', 'regex:/^[A-Z]{2}$/'],
            'maximum_distance_km' => ['nullable', 'numeric', 'gte:0'],
            'needed_by' => $neededByRules,
            'status' => ['nullable', Rule::in($this->allowedStatuses())],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'gallery_images' => ['nullable', 'array', 'max:8'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_featured_image' => ['nullable', 'boolean'],
            'remove_gallery_images' => ['nullable', 'array'],
            'remove_gallery_images.*' => ['string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.gt' => 'Quantity must be greater than zero.',
            'max_price_per_unit.gte' => 'Maximum price must be zero or greater.',
            'maximum_distance_km.gte' => 'Maximum distance must be zero or greater.',
            'currency.regex' => 'Currency must be a 3-letter ISO code such as PKR.',
            'country_code.regex' => 'Country code must be a 2-letter ISO code such as PK.',
            'needed_by.after_or_equal' => 'The needed-by date must be today or a future date.',
            'acceptable_conditions.*.in' => 'Select acceptable conditions from the available list.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $properties = $this->input('required_properties');

            if (is_string($properties)) {
                $validator->errors()->add(
                    'required_properties',
                    'Required properties must be a valid JSON object of named attributes.'
                );
            }

            if (is_array($properties) && array_is_list($properties) && $properties !== []) {
                $validator->errors()->add(
                    'required_properties',
                    'Required properties must be a JSON object of named attributes.'
                );
            }

            $conditions = $this->input('acceptable_conditions');

            if (is_string($conditions)) {
                $validator->errors()->add(
                    'acceptable_conditions',
                    'Acceptable conditions must be a valid JSON array of condition names.'
                );
            }

            $requirement = $this->route('materialRequirement');
            $existing = $requirement instanceof MaterialRequirement ? ($requirement->gallery_images ?? []) : [];
            $remove = $this->input('remove_gallery_images', []);
            $kept = count(array_diff($existing, is_array($remove) ? $remove : []));
            $incoming = count($this->file('gallery_images', []) ?? []);

            if ($kept + $incoming > 8) {
                $validator->errors()->add('gallery_images', 'A gallery can include up to 8 images.');
            }
        });
    }

    /**
     * @return list<string>
     */
    private function allowedStatuses(): array
    {
        $statuses = ['active', 'fulfilled'];
        $requirement = $this->route('materialRequirement');

        if ($requirement instanceof MaterialRequirement && in_array($requirement->status, ['cancelled', 'archived'], true)) {
            $statuses[] = $requirement->status;
        }

        return $statuses;
    }

    protected function prepareForValidation(): void
    {
        $merge = [
            'material_category_id' => $this->filled('material_category_id') ? $this->input('material_category_id') : null,
            'currency' => strtoupper(trim((string) $this->input('currency', 'PKR'))) ?: 'PKR',
            'country_code' => $this->filled('country_code')
                ? strtoupper(trim((string) $this->input('country_code')))
                : 'PK',
            'max_price_per_unit' => $this->filled('max_price_per_unit') ? $this->input('max_price_per_unit') : null,
            'status' => $this->filled('status') ? $this->input('status') : 'active',
        ];

        if ($this->exists('required_properties')) {
            $merge['required_properties'] = $this->normalizeJsonObject($this->input('required_properties'));
        }

        if ($this->exists('acceptable_conditions')) {
            $merge['acceptable_conditions'] = $this->normalizeJsonArray($this->input('acceptable_conditions'));
        }

        if ($this->exists('exchange_accepted')) {
            $merge['exchange_accepted'] = $this->boolean('exchange_accepted');
        } elseif ($this->isMethod('post')) {
            $merge['exchange_accepted'] = false;
        }

        foreach (['maximum_distance_km', 'needed_by'] as $field) {
            if ($this->exists($field)) {
                $merge[$field] = $this->filled($field) ? $this->input($field) : null;
            }
        }

        $this->merge($merge);
    }

    private function normalizeJsonObject(mixed $value): mixed
    {
        if (is_string($value)) {
            $trimmed = trim($value);

            if ($trimmed === '') {
                return null;
            }

            $decoded = json_decode($trimmed, true);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $trimmed;
        }

        if ($value === []) {
            return null;
        }

        return $value;
    }

    private function normalizeJsonArray(mixed $value): mixed
    {
        if (is_string($value)) {
            $trimmed = trim($value);

            if ($trimmed === '') {
                return null;
            }

            $decoded = json_decode($trimmed, true);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $trimmed;
        }

        if ($value === []) {
            return null;
        }

        return $value;
    }
}
