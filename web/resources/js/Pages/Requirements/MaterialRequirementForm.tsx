import ImageUploadFields, { GalleryImage } from '@/Components/ImageUploadFields';
import { FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';

export type MaterialCategory = {
    id: number;
    name: string;
    parent_id: number | null;
};

export type MaterialRequirementFormData = {
    material_category_id: string;
    title: string;
    description: string;
    material_name: string;
    quantity: string;
    unit: string;
    max_price_per_unit: string;
    city: string;
    status: 'active' | 'fulfilled' | 'cancelled' | 'archived';
    featured_image: File | null;
    gallery_images: File[];
    remove_featured_image: boolean;
    remove_gallery_images: string[];
};

type RequirementRecord = {
    material_category_id: number | null;
    title: string;
    description: string;
    material_name: string | null;
    quantity: string | number;
    unit: string;
    max_price_per_unit: string | number | null;
    city: string;
    status: 'active' | 'fulfilled' | 'cancelled' | 'archived';
    featured_image_url?: string | null;
    gallery_image_urls?: GalleryImage[];
};

type Defaults = {
    city?: string | null;
    country_code?: string | null;
    currency?: string | null;
    status?: string | null;
    exchange_accepted?: boolean;
};

type Props = {
    categories: MaterialCategory[];
    requirement?: RequirementRecord;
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

export default function MaterialRequirementForm({
    categories,
    requirement,
    defaults,
    submitLabel,
    method,
    action,
}: Props) {
    const { data, setData, post, processing, errors, transform } =
        useForm<MaterialRequirementFormData>({
            material_category_id: requirement?.material_category_id
                ? String(requirement.material_category_id)
                : '',
            title: requirement?.title ?? '',
            description: requirement?.description ?? '',
            material_name: requirement?.material_name ?? '',
            quantity: stringifyValue(requirement?.quantity),
            unit: requirement?.unit ?? 'kg',
            max_price_per_unit: stringifyValue(requirement?.max_price_per_unit),
            city: requirement?.city ?? defaults?.city ?? '',
            status: requirement?.status ?? 'active',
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
        }));

        post(action, { forceFormData: true });
    };

    return (
        <form onSubmit={submit} className="space-y-6">
            {categories.length === 0 && (
                <div className="rounded-xl border border-[#E6DCC8] bg-[#F5EBD5] px-4 py-3 text-sm text-[#80652E]">
                    No material categories are available yet. You can still save a
                    requirement, and a category can be added later.
                </div>
            )}

            <ImageUploadFields
                featuredImageUrl={requirement?.featured_image_url}
                galleryImages={requirement?.gallery_image_urls}
                featuredImage={data.featured_image}
                galleryFiles={data.gallery_images}
                removeFeatured={data.remove_featured_image}
                removeGallery={data.remove_gallery_images}
                errors={errors as Record<string, string | undefined>}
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
                    <h3 className="text-lg font-semibold text-[#355B3E]">Describe what you need</h3>
                    <p className="mt-1 text-sm text-[#7A7166]">
                        Matching uses this description. Write the material, intended use,
                        and any important constraints in plain language.
                    </p>
                </div>

                <div className="grid gap-5 sm:grid-cols-2">
                    <div className="sm:col-span-2">
                        <label htmlFor="title" className={labelClass}>
                            Requirement title *
                        </label>
                        <input
                            id="title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            className={inputClass}
                            maxLength={180}
                            placeholder="e.g. Need cotton fabric for production"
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
                            Category
                        </label>
                        <select
                            id="material_category_id"
                            value={data.material_category_id}
                            onChange={(e) => setData('material_category_id', e.target.value)}
                            className={inputClass}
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
                            placeholder="Describe the material you need, how it will be used, and any sourcing notes."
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
                        <label htmlFor="max_price_per_unit" className={labelClass}>
                            Maximum price per unit
                        </label>
                        <input
                            id="max_price_per_unit"
                            type="number"
                            min="0"
                            step="0.01"
                            value={data.max_price_per_unit}
                            onChange={(e) => setData('max_price_per_unit', e.target.value)}
                            className={inputClass}
                            placeholder="Optional, PKR"
                        />
                        {errors.max_price_per_unit && (
                            <p className="mt-1 text-sm text-red-600">{errors.max_price_per_unit}</p>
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

                    {requirement && (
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
                                        e.target.value as MaterialRequirementFormData['status'],
                                    )
                                }
                                className={inputClass}
                            >
                                <option value="active">Active</option>
                                <option value="fulfilled">Fulfilled</option>
                                {requirement.status === 'cancelled' && (
                                    <option value="cancelled">Cancelled</option>
                                )}
                                {requirement.status === 'archived' && (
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
                    href={route('requirements.index')}
                    className="text-sm font-semibold text-[#355B3E] hover:text-[#78915D]"
                >
                    Back to requirements
                </Link>

                <button
                    type="submit"
                    disabled={processing}
                    className="rounded-lg bg-[#355B3E] px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#294831] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {processing ? 'Saving...' : submitLabel}
                </button>
            </div>
        </form>
    );
}
