<?php

namespace App\Http\Requests;

use App\Models\MaterialListing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MaterialListingRequest extends FormRequest
{
    public const CITIES = [
        'Abbottabad',
        'Attock',
        'Bahawalpur',
        'Bannu',
        'Chakwal',
        'Chiniot',
        'Dera Ghazi Khan',
        'Dera Ismail Khan',
        'Faisalabad',
        'Ghotki',
        'Gujranwala',
        'Gujrat',
        'Gwadar',
        'Hyderabad',
        'Islamabad',
        'Jacobabad',
        'Jhang',
        'Jhelum',
        'Karachi',
        'Kasur',
        'Khairpur',
        'Khanewal',
        'Kohat',
        'Lahore',
        'Larkana',
        'Mardan',
        'Mingora',
        'Mirpur',
        'Multan',
        'Muzaffarabad',
        'Nawabshah',
        'Nowshera',
        'Okara',
        'Peshawar',
        'Quetta',
        'Rahim Yar Khan',
        'Rawalpindi',
        'Sahiwal',
        'Sargodha',
        'Sheikhupura',
        'Shikarpur',
        'Sialkot',
        'Sukkur',
        'Tando Adam',
        'Thatta',
        'Turbat',
        'Vehari',
        'Wah Cantt',
    ];

    public function authorize(): bool
    {
        return $this->user()?->hasRole('business') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'material_category_id' => ['required', 'integer', 'exists:material_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'material_name' => ['required', 'string', 'max:150'],
            'material_properties' => ['nullable', 'array'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit' => ['required', 'string', 'max:20'],
            'condition' => ['nullable', 'string', 'max:50'],
            'price_per_unit' => ['nullable', 'numeric', 'gte:0'],
            'currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'exchange_allowed' => ['nullable', 'boolean'],
            'minimum_order_quantity' => ['nullable', 'numeric', 'gt:0', 'lte:quantity'],
            'city' => ['required', 'string', 'max:100', Rule::in(self::CITIES)],
            'country_code' => ['nullable', 'string', 'size:2', 'regex:/^[A-Z]{2}$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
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
            'minimum_order_quantity.gt' => 'Minimum order quantity must be greater than zero.',
            'minimum_order_quantity.lte' => 'Minimum order quantity cannot exceed the available quantity.',
            'price_per_unit.gte' => 'Price must be zero or greater.',
            'currency.regex' => 'Currency must be a 3-letter ISO code such as PKR.',
            'country_code.regex' => 'Country code must be a 2-letter ISO code such as PK.',
            'available_until.after_or_equal' => 'The available until date must be on or after the available from date.',
            'latitude.required_with' => 'Latitude is required when longitude is provided.',
            'longitude.required_with' => 'Longitude is required when latitude is provided.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $properties = $this->input('material_properties');

            if (is_array($properties) && array_is_list($properties) && $properties !== []) {
                $validator->errors()->add(
                    'material_properties',
                    'Material properties must be a JSON object of named attributes.'
                );
            }

            $listing = $this->route('materialListing');
            $existing = $listing instanceof MaterialListing ? ($listing->gallery_images ?? []) : [];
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
        $statuses = ['active', 'reserved', 'completed'];
        $listing = $this->route('materialListing');

        if ($listing instanceof MaterialListing && $listing->status === 'archived') {
            $statuses[] = 'archived';
        }

        return $statuses;
    }

    protected function prepareForValidation(): void
    {
        $properties = $this->input('material_properties');

        if (is_string($properties)) {
            $trimmed = trim($properties);

            if ($trimmed === '') {
                $properties = null;
            } else {
                $decoded = json_decode($trimmed, true);
                $properties = json_last_error() === JSON_ERROR_NONE ? $decoded : $trimmed;
            }
        }

        if ($properties === []) {
            $properties = null;
        }

        $merge = [
            'currency' => strtoupper(trim((string) $this->input('currency', 'PKR'))) ?: 'PKR',
            'country_code' => $this->filled('country_code')
                ? strtoupper(trim((string) $this->input('country_code')))
                : 'PK',
            'price_per_unit' => $this->filled('price_per_unit') ? $this->input('price_per_unit') : null,
            'status' => $this->filled('status') ? $this->input('status') : 'active',
        ];

        if ($this->exists('material_properties')) {
            $merge['material_properties'] = $properties;
        }

        if ($this->exists('exchange_allowed')) {
            $merge['exchange_allowed'] = $this->boolean('exchange_allowed');
        } elseif ($this->isMethod('post')) {
            $merge['exchange_allowed'] = false;
        }

        foreach (['minimum_order_quantity', 'condition', 'address', 'latitude', 'longitude', 'available_from', 'available_until'] as $field) {
            if ($this->exists($field)) {
                $merge[$field] = $this->filled($field) ? $this->input($field) : null;
            }
        }

        $this->merge($merge);
    }
}
