import ImageUploadFields, { GalleryImage } from '@/Components/ImageUploadFields';
import { FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';

export type MaterialCategory = {
    id: number;
    name: string;
    parent_id: number | null;
};

type PropertyRow = {
    key: string;
    value: string;
};

export type MaterialListingFormData = {
    material_category_id: string;
    title: string;
    description: string;
    material_name: string;
    material_properties: PropertyRow[];
    quantity: string;
    unit: string;
    condition: string;
    price_per_unit: string;
    currency: string;
    exchange_allowed: boolean;
    minimum_order_quantity: string;
    city: string;
    country_code: string;
    address: string;
    latitude: string;
    longitude: string;
    available_from: string;
    available_until: string;
    status: 'active' | 'reserved' | 'completed' | 'archived';
    featured_image: File | null;
    gallery_images: File[];
    remove_featured_image: boolean;
    remove_gallery_images: string[];
};

type ListingRecord = {
    material_category_id: number;
    title: string;
    description: string;
    material_name: string;
    material_properties: Record<string, unknown> | null;
    quantity: string | number;
    unit: string;
    condition: string | null;
    price_per_unit: string | number | null;
    currency: string;
    exchange_allowed: boolean;
    minimum_order_quantity: string | number | null;
    city: string;
    country_code: string | null;
    address: string | null;
    latitude: string | number | null;
    longitude: string | number | null;
    available_from: string | null;
    available_until: string | null;
    status: 'active' | 'reserved' | 'completed' | 'archived';
    featured_image_url?: string | null;
    gallery_image_urls?: GalleryImage[];
};

type Defaults = {
    city?: string | null;
    country_code?: string | null;
    address?: string | null;
    latitude?: string | number | null;
    longitude?: string | number | null;
    currency?: string | null;
    status?: string | null;
    exchange_allowed?: boolean;
};

type Props = {
    categories: MaterialCategory[];
    listing?: ListingRecord;
    defaults?: Defaults;
    submitLabel: string;
    method: 'post' | 'put';
    action: string;
};

const PAKISTANI_CITIES = [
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

const UNITS = ['kg', 'g', 'ton', 'lb', 'piece', 'm', 'm2', 'm3', 'liter', 'roll', 'sheet', 'bag'];

const CONDITIONS = ['New', 'Like new', 'Good', 'Fair', 'Salvage', 'Mixed'];

const inputClass =
    'mt-1 block w-full rounded-lg border border-[#D8D2C5] bg-white px-3 py-2.5 text-sm text-[#493F35] shadow-sm outline-none transition focus:border-[#355B3E] focus:ring-2 focus:ring-[#A3B18A]/40';

const labelClass = 'block text-sm font-medium text-[#493F35]';

function stringifyValue(value: string | number | null | undefined): string {
    if (value === null || value === undefined) {
        return '';
    }

    return String(value);
}

function dateValue(value: string | null | undefined): string {
    return value ? value.slice(0, 10) : '';
}

function propertyRows(properties: Record<string, unknown> | null | undefined): PropertyRow[] {
    if (!properties) {
        return [];
    }

    return Object.entries(properties).map(([key, value]) => ({
        key,
        value:
            typeof value === 'string' || typeof value === 'number'
                ? String(value)
                : JSON.stringify(value),
    }));
}

function propertiesObject(rows: PropertyRow[]): Record<string, string> | null {
    const properties = rows.reduce<Record<string, string>>((carry, row) => {
        const key = row.key.trim();
        const value = row.value.trim();

        if (key !== '' && value !== '') {
            carry[key] = value;
        }

        return carry;
    }, {});

    return Object.keys(properties).length > 0 ? properties : null;
}

function categoryLabel(category: MaterialCategory, categories: MaterialCategory[]): string {
    if (!category.parent_id) {
        return category.name;
    }

    const parent = categories.find((item) => item.id === category.parent_id);

    return parent ? `${parent.name} / ${category.name}` : category.name;
}

export default function MaterialListingForm({
    categories,
    listing,
    defaults,
    submitLabel,
    method,
    action,
}: Props) {
    const { data, setData, post, processing, errors, transform } =
        useForm<MaterialListingFormData>({
            material_category_id: listing ? String(listing.material_category_id) : '',
            title: listing?.title ?? '',
            description: listing?.description ?? '',
            material_name: listing?.material_name ?? '',
            material_properties: propertyRows(listing?.material_properties),
            quantity: stringifyValue(listing?.quantity),
            unit: listing?.unit ?? 'kg',
            condition: listing?.condition ?? '',
            price_per_unit: stringifyValue(listing?.price_per_unit),
            currency: listing?.currency ?? defaults?.currency ?? 'PKR',
            exchange_allowed: listing?.exchange_allowed ?? defaults?.exchange_allowed ?? false,
            minimum_order_quantity: stringifyValue(listing?.minimum_order_quantity),
            city: listing?.city ?? defaults?.city ?? '',
            country_code: listing?.country_code ?? defaults?.country_code ?? 'PK',
            address: listing?.address ?? defaults?.address ?? '',
            latitude: stringifyValue(listing?.latitude ?? defaults?.latitude),
            longitude: stringifyValue(listing?.longitude ?? defaults?.longitude),
            available_from: dateValue(listing?.available_from),
            available_until: dateValue(listing?.available_until),
            status: listing?.status ?? 'active',
            featured_image: null,
            gallery_images: [],
            remove_featured_image: false,
            remove_gallery_images: [],
        });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        transform((form) => ({
            ...form,
            ...(method === 'put' ? { _method: 'put' } : {}),
            material_category_id: form.material_category_id
                ? Number(form.material_category_id)
                : '',
            material_properties: propertiesObject(form.material_properties),
        }));

        post(action, { forceFormData: true });
    };

    const categoriesUnavailable = categories.length === 0;
    const propertyErrors = errors as Record<string, string | undefined>;

    return (
        <form onSubmit={submit} className="space-y-6">
            {categoriesUnavailable && (
                <div className="rounded-xl border border-[#E6DCC8] bg-[#F5EBD5] px-4 py-3 text-sm text-[#80652E]">
                    No material categories are available yet. A listing cannot be
                    saved until categories have been added to the system.
                </div>
            )}

            <ImageUploadFields
                featuredImageUrl={listing?.featured_image_url}
                galleryImages={listing?.gallery_image_urls}
                featuredImage={data.featured_image}
                galleryFiles={data.gallery_images}
                removeFeatured={data.remove_featured_image}
                removeGallery={data.remove_gallery_images}
                errors={propertyErrors}
                onFeaturedChange={(file) => setData('featured_image', file)}
                onGalleryChange={(files) => setData('gallery_images', files)}
                onRemoveFeatured={(value) => setData('remove_featured_image', value)}
                onToggleRemoveGallery={(path) =>
                    setData(
                        'remove_gallery_images',
                        data.remove_gallery_images.includes(path)
                            ? data.remove_gallery_images.filter((item) => item !== path)
                            : [...data.remove_gallery_images, path],
                    )
                }
            />

            <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
                <div className="mb-6 border-b border-[#EEE8DC] pb-4">
                    <h3 className="text-lg font-semibold text-[#355B3E]">Describe the surplus material</h3>
                    <p className="mt-1 text-sm text-[#7A7166]">
                        Matching uses this description. Include the material, condition,
                        quantity notes, and any reuse details in plain language.
                    </p>
                </div>

                <div className="grid gap-5 sm:grid-cols-2">
                    <div className="sm:col-span-2">
                        <label htmlFor="title" className={labelClass}>
                            Listing title *
                        </label>
                        <input
                            id="title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            className={inputClass}
                            maxLength={180}
                            placeholder="e.g. Surplus cotton fabric rolls"
                            required
                        />
                        {errors.title && <p className="mt-1 text-sm text-red-600">{errors.title}</p>}
                    </div>

                    <div>
                        <label htmlFor="material_name" className={labelClass}>
                            Material name *
                        </label>
                        <input
                            id="material_name"
                            value={data.material_name}
                            onChange={(e) => setData('material_name', e.target.value)}
                            className={inputClass}
                            maxLength={150}
                            placeholder="e.g. Cotton fabric"
                            required
                        />
                        {errors.material_name && (
                            <p className="mt-1 text-sm text-red-600">{errors.material_name}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="material_category_id" className={labelClass}>
                            Category *
                        </label>
                        <select
                            id="material_category_id"
                            value={data.material_category_id}
                            onChange={(e) => setData('material_category_id', e.target.value)}
                            className={inputClass}
                            required
                            disabled={categoriesUnavailable}
                        >
                            <option value="">Select category</option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {categoryLabel(category, categories)}
                                </option>
                            ))}
                        </select>
                        {errors.material_category_id && (
                            <p className="mt-1 text-sm text-red-600">{errors.material_category_id}</p>
                        )}
                    </div>

                    <div className="sm:col-span-2">
                        <label htmlFor="description" className={labelClass}>
                            Description *
                        </label>
                        <textarea
                            id="description"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            className={inputClass}
                            rows={6}
                            placeholder="Describe the material, condition, origin, and how it can be reused."
                            required
                        />
                        {errors.description && (
                            <p className="mt-1 text-sm text-red-600">{errors.description}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="quantity" className={labelClass}>
                            Quantity *
                        </label>
                        <input
                            id="quantity"
                            type="number"
                            min="0.001"
                            step="0.001"
                            value={data.quantity}
                            onChange={(e) => setData('quantity', e.target.value)}
                            className={inputClass}
                            required
                        />
                        {errors.quantity && (
                            <p className="mt-1 text-sm text-red-600">{errors.quantity}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="unit" className={labelClass}>
                            Unit *
                        </label>
                        <select
                            id="unit"
                            value={data.unit}
                            onChange={(e) => setData('unit', e.target.value)}
                            className={inputClass}
                            required
                        >
                            {UNITS.map((unit) => (
                                <option key={unit} value={unit}>
                                    {unit}
                                </option>
                            ))}
                        </select>
                        {errors.unit && <p className="mt-1 text-sm text-red-600">{errors.unit}</p>}
                    </div>

                    <div>
                        <label htmlFor="minimum_order_quantity" className={labelClass}>
                            Minimum order
                        </label>
                        <input
                            id="minimum_order_quantity"
                            type="number"
                            min="0.001"
                            step="0.001"
                            value={data.minimum_order_quantity}
                            onChange={(e) => setData('minimum_order_quantity', e.target.value)}
                            className={inputClass}
                            placeholder="Optional"
                        />
                        {errors.minimum_order_quantity && (
                            <p className="mt-1 text-sm text-red-600">{errors.minimum_order_quantity}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="condition" className={labelClass}>
                            Condition
                        </label>
                        <select
                            id="condition"
                            value={data.condition}
                            onChange={(e) => setData('condition', e.target.value)}
                            className={inputClass}
                        >
                            <option value="">Not specified</option>
                            {CONDITIONS.map((condition) => (
                                <option key={condition} value={condition}>
                                    {condition}
                                </option>
                            ))}
                        </select>
                        {errors.condition && (
                            <p className="mt-1 text-sm text-red-600">{errors.condition}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="price_per_unit" className={labelClass}>
                            Price per unit
                        </label>
                        <input
                            id="price_per_unit"
                            type="number"
                            min="0"
                            step="0.01"
                            value={data.price_per_unit}
                            onChange={(e) => setData('price_per_unit', e.target.value)}
                            className={inputClass}
                            placeholder="Optional"
                        />
                        {errors.price_per_unit && (
                            <p className="mt-1 text-sm text-red-600">{errors.price_per_unit}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="currency" className={labelClass}>
                            Currency
                        </label>
                        <input
                            id="currency"
                            value={data.currency}
                            onChange={(e) => setData('currency', e.target.value.toUpperCase())}
                            className={inputClass}
                            maxLength={3}
                            placeholder="PKR"
                        />
                        {errors.currency && (
                            <p className="mt-1 text-sm text-red-600">{errors.currency}</p>
                        )}
                    </div>

                    <div className="sm:col-span-2">
                        <label className="inline-flex items-center gap-2 text-sm font-medium text-[#493F35]">
                            <input
                                type="checkbox"
                                checked={data.exchange_allowed}
                                onChange={(e) => setData('exchange_allowed', e.target.checked)}
                                className="rounded border-[#D8D2C5] text-[#355B3E] shadow-sm focus:ring-[#A3B18A]"
                            />
                            Exchange allowed
                        </label>
                        {errors.exchange_allowed && (
                            <p className="mt-1 text-sm text-red-600">{errors.exchange_allowed}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="available_from" className={labelClass}>
                            Available from
                        </label>
                        <input
                            id="available_from"
                            type="date"
                            value={data.available_from}
                            onChange={(e) => setData('available_from', e.target.value)}
                            className={inputClass}
                        />
                        {errors.available_from && (
                            <p className="mt-1 text-sm text-red-600">{errors.available_from}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="available_until" className={labelClass}>
                            Available until
                        </label>
                        <input
                            id="available_until"
                            type="date"
                            value={data.available_until}
                            onChange={(e) => setData('available_until', e.target.value)}
                            className={inputClass}
                        />
                        {errors.available_until && (
                            <p className="mt-1 text-sm text-red-600">{errors.available_until}</p>
                        )}
                    </div>

                    {listing && (
                        <div>
                            <label htmlFor="status" className={labelClass}>
                                Status
                            </label>
                            <select
                                id="status"
                                value={data.status}
                                onChange={(e) =>
                                    setData(
                                        'status',
                                        e.target.value as MaterialListingFormData['status'],
                                    )
                                }
                                className={inputClass}
                            >
                                <option value="active">Active</option>
                                <option value="reserved">Reserved</option>
                                <option value="completed">Completed</option>
                                {listing.status === 'archived' && (
                                    <option value="archived">Archived</option>
                                )}
                            </select>
                            {errors.status && (
                                <p className="mt-1 text-sm text-red-600">{errors.status}</p>
                            )}
                        </div>
                    )}
                </div>
            </section>

            <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
                <div className="mb-6 border-b border-[#EEE8DC] pb-4">
                    <h3 className="text-lg font-semibold text-[#355B3E]">Location</h3>
                    <p className="mt-1 text-sm text-[#7A7166]">
                        City is required. Address and coordinates are optional.
                    </p>
                </div>

                <div className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="city" className={labelClass}>
                            City *
                        </label>
                        <select
                            id="city"
                            value={data.city}
                            onChange={(e) => setData('city', e.target.value)}
                            className={inputClass}
                            required
                        >
                            <option value="">Select city</option>
                            {PAKISTANI_CITIES.map((city) => (
                                <option key={city} value={city}>
                                    {city}
                                </option>
                            ))}
                        </select>
                        {errors.city && <p className="mt-1 text-sm text-red-600">{errors.city}</p>}
                    </div>

                    <div>
                        <label htmlFor="country_code" className={labelClass}>
                            Country code
                        </label>
                        <input
                            id="country_code"
                            value={data.country_code}
                            onChange={(e) => setData('country_code', e.target.value.toUpperCase())}
                            className={inputClass}
                            maxLength={2}
                            placeholder="PK"
                        />
                        {errors.country_code && (
                            <p className="mt-1 text-sm text-red-600">{errors.country_code}</p>
                        )}
                    </div>

                    <div className="sm:col-span-2">
                        <label htmlFor="address" className={labelClass}>
                            Address
                        </label>
                        <input
                            id="address"
                            value={data.address}
                            onChange={(e) => setData('address', e.target.value)}
                            className={inputClass}
                            maxLength={1000}
                            placeholder="Optional street or area"
                        />
                        {errors.address && (
                            <p className="mt-1 text-sm text-red-600">{errors.address}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="latitude" className={labelClass}>
                            Latitude
                        </label>
                        <input
                            id="latitude"
                            type="number"
                            step="0.0000001"
                            value={data.latitude}
                            onChange={(e) => setData('latitude', e.target.value)}
                            className={inputClass}
                            placeholder="Optional"
                        />
                        {errors.latitude && (
                            <p className="mt-1 text-sm text-red-600">{errors.latitude}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="longitude" className={labelClass}>
                            Longitude
                        </label>
                        <input
                            id="longitude"
                            type="number"
                            step="0.0000001"
                            value={data.longitude}
                            onChange={(e) => setData('longitude', e.target.value)}
                            className={inputClass}
                            placeholder="Optional"
                        />
                        {errors.longitude && (
                            <p className="mt-1 text-sm text-red-600">{errors.longitude}</p>
                        )}
                    </div>
                </div>
            </section>

            <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
                <div className="mb-6 flex flex-col gap-3 border-b border-[#EEE8DC] pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 className="text-lg font-semibold text-[#355B3E]">Material properties</h3>
                        <p className="mt-1 text-sm text-[#7A7166]">
                            Optional named details such as grade, width, or GSM.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={() =>
                            setData('material_properties', [
                                ...data.material_properties,
                                { key: '', value: '' },
                            ])
                        }
                        className="rounded-lg border border-[#E6DCC8] px-3 py-2 text-sm font-semibold text-[#355B3E] hover:bg-[#FAF7F0]"
                    >
                        Add property
                    </button>
                </div>

                {data.material_properties.length === 0 ? (
                    <p className="text-sm text-[#817969]">No extra properties added.</p>
                ) : (
                    <div className="space-y-3">
                        {data.material_properties.map((property, index) => (
                            <div key={index} className="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                                <input
                                    value={property.key}
                                    onChange={(e) => {
                                        const next = [...data.material_properties];
                                        next[index] = { ...next[index], key: e.target.value };
                                        setData('material_properties', next);
                                    }}
                                    className={inputClass}
                                    placeholder="Name, e.g. grade"
                                />
                                <input
                                    value={property.value}
                                    onChange={(e) => {
                                        const next = [...data.material_properties];
                                        next[index] = { ...next[index], value: e.target.value };
                                        setData('material_properties', next);
                                    }}
                                    className={inputClass}
                                    placeholder="Value, e.g. A"
                                />
                                <button
                                    type="button"
                                    onClick={() =>
                                        setData(
                                            'material_properties',
                                            data.material_properties.filter((_, itemIndex) => itemIndex !== index),
                                        )
                                    }
                                    className="mt-1 rounded-lg border border-[#E6DCC8] px-3 py-2 text-sm font-semibold text-[#875C49] hover:bg-[#FAF7F0]"
                                >
                                    Remove
                                </button>
                            </div>
                        ))}
                    </div>
                )}
                {propertyErrors.material_properties && (
                    <p className="mt-2 text-sm text-red-600">{propertyErrors.material_properties}</p>
                )}
            </section>

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <Link
                    href={route('materials.index')}
                    className="text-sm font-semibold text-[#355B3E] hover:text-[#78915D]"
                >
                    Back to listings
                </Link>

                <button
                    type="submit"
                    disabled={processing || categoriesUnavailable}
                    className="rounded-lg bg-[#355B3E] px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#294831] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {processing ? 'Saving...' : submitLabel}
                </button>
            </div>
        </form>
    );
}
