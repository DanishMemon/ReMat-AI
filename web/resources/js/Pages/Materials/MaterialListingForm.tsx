import { FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';

export type MaterialCategory = {
    id: number;
    name: string;
    parent_id: number | null;
};

export type MaterialListingFormData = {
    material_category_id: string;
    title: string;
    description: string;
    material_name: string;
    quantity: string;
    unit: string;
    price_per_unit: string;
    city: string;
    status: 'active' | 'reserved' | 'completed' | 'archived';
};

type ListingRecord = {
    material_category_id: number;
    title: string;
    description: string;
    material_name: string;
    quantity: string | number;
    unit: string;
    price_per_unit: string | number | null;
    city: string;
    status: 'active' | 'reserved' | 'completed' | 'archived';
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

const inputClass =
    'mt-1 block w-full rounded-lg border border-[#D8D2C5] bg-white px-3 py-2.5 text-sm text-[#493F35] shadow-sm outline-none transition focus:border-[#355B3E] focus:ring-2 focus:ring-[#A3B18A]/40';

const labelClass = 'block text-sm font-medium text-[#493F35]';

function stringifyValue(value: string | number | null | undefined): string {
    if (value === null || value === undefined) {
        return '';
    }

    return String(value);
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
    const { data, setData, post, put, processing, errors, transform } =
        useForm<MaterialListingFormData>({
            material_category_id: listing ? String(listing.material_category_id) : '',
            title: listing?.title ?? '',
            description: listing?.description ?? '',
            material_name: listing?.material_name ?? '',
            quantity: stringifyValue(listing?.quantity),
            unit: listing?.unit ?? 'kg',
            price_per_unit: stringifyValue(listing?.price_per_unit),
            city: listing?.city ?? defaults?.city ?? '',
            status: listing?.status ?? 'active',
        });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        transform((form) => ({
            ...form,
            material_category_id: form.material_category_id
                ? Number(form.material_category_id)
                : '',
        }));

        if (method === 'put') {
            put(action);
            return;
        }

        post(action);
    };

    const categoriesUnavailable = categories.length === 0;

    return (
        <form onSubmit={submit} className="space-y-6">
            {categoriesUnavailable && (
                <div className="rounded-xl border border-[#E6DCC8] bg-[#F5EBD5] px-4 py-3 text-sm text-[#80652E]">
                    No material categories are available yet. A listing cannot be
                    saved until categories have been added to the system.
                </div>
            )}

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
                            placeholder="Optional, PKR"
                        />
                        {errors.price_per_unit && (
                            <p className="mt-1 text-sm text-red-600">{errors.price_per_unit}</p>
                        )}
                    </div>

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
