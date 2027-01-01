import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import MaterialImageGallery from '@/Components/MaterialImageGallery';
import Modal from '@/Components/Modal';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import FlashMessages from './FlashMessages';

type MaterialCategory = {
    id: number;
    name: string;
    parent_id: number | null;
};

type MaterialListing = {
    id: number;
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
    featured_image_url: string | null;
    gallery_image_urls: { path: string; url: string }[];
    material_category: MaterialCategory | null;
    matches_count: number;
    created_at: string;
    updated_at: string;
};

type Props = {
    listing: MaterialListing;
};

const statusStyles: Record<MaterialListing['status'], string> = {
    active: 'bg-[#E9EFE3] text-[#355B3E]',
    reserved: 'bg-[#F5EBD5] text-[#80652E]',
    completed: 'bg-[#E8E5DF] text-[#493F35]',
    archived: 'bg-[#F3E8E2] text-[#875C49]',
};

function formatDate(value: string | null): string {
    if (!value) {
        return 'Not specified';
    }

    return value.slice(0, 10);
}

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <p className="text-xs font-semibold uppercase tracking-wider text-[#817969]">
                {label}
            </p>
            <p className="mt-1 text-sm text-[#493F35]">{value}</p>
        </div>
    );
}

export default function Show({ listing }: Props) {
    const [confirmingArchive, setConfirmingArchive] = useState(false);
    const [archiving, setArchiving] = useState(false);

    const archiveListing = () => {
        setArchiving(true);
        router.patch(
            route('materials.archive', listing.id),
            {},
            {
                onFinish: () => {
                    setArchiving(false);
                    setConfirmingArchive(false);
                },
            },
        );
    };

    const priceLabel =
        listing.price_per_unit == null
            ? listing.exchange_allowed
                ? 'Exchange only'
                : 'Contact for price'
            : `${listing.currency} ${listing.price_per_unit}`;

    return (
        <AuthenticatedLayout>
            <Head title={listing.title} />

            <div className="mx-auto max-w-5xl space-y-6">
                <FlashMessages />

                <section className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                            Material listing
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                            {listing.title}
                        </h1>
                        <p className="mt-2 text-sm text-[#817969]">{listing.material_name}</p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link
                            href={route('matches.index', { listing_id: listing.id })}
                            className="inline-flex items-center rounded-lg border border-[#E6DCC8] bg-white px-4 py-2.5 text-sm font-semibold text-[#355B3E] transition hover:bg-[#FAF7F0]"
                        >
                            View matches ({listing.matches_count ?? 0})
                        </Link>
                        <Link
                            href={route('materials.edit', listing.id)}
                            className="inline-flex items-center rounded-lg bg-[#355B3E] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#29482F]"
                        >
                            Edit
                        </Link>
                        {listing.status !== 'archived' && (
                            <button
                                type="button"
                                onClick={() => setConfirmingArchive(true)}
                                className="inline-flex items-center rounded-lg border border-[#E6DCC8] bg-white px-4 py-2.5 text-sm font-semibold text-[#875C49] transition hover:bg-[#FAF7F0]"
                            >
                                Archive
                            </button>
                        )}
                    </div>
                </section>

                <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
                    <div className="mb-6 flex flex-wrap items-center gap-3">
                        <span
                            className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize ${statusStyles[listing.status]}`}
                        >
                            {listing.status}
                        </span>
                        <span className="text-sm text-[#817969]">
                            {listing.material_category?.name ?? 'Uncategorized'}
                        </span>
                    </div>

                    <MaterialImageGallery
                        featuredImageUrl={listing.featured_image_url}
                        galleryImages={listing.gallery_image_urls}
                        title={listing.title}
                    />

                    <p className="text-sm leading-6 text-[#493F35]">{listing.description}</p>

                    <div className="mt-8 grid gap-5 sm:grid-cols-2">
                        <Detail
                            label="Quantity"
                            value={`${listing.quantity} ${listing.unit}`}
                        />
                        <Detail
                            label="Minimum order"
                            value={
                                listing.minimum_order_quantity == null
                                    ? 'Not specified'
                                    : `${listing.minimum_order_quantity} ${listing.unit}`
                            }
                        />
                        <Detail label="Condition" value={listing.condition ?? 'Not specified'} />
                        <Detail label="Price" value={priceLabel} />
                        <Detail
                            label="Exchange"
                            value={listing.exchange_allowed ? 'Allowed' : 'Not allowed'}
                        />
                        <Detail
                            label="Location"
                            value={[listing.city, listing.country_code].filter(Boolean).join(', ')}
                        />
                        <Detail label="Address" value={listing.address ?? 'Not specified'} />
                        <Detail
                            label="Coordinates"
                            value={
                                listing.latitude != null && listing.longitude != null
                                    ? `${listing.latitude}, ${listing.longitude}`
                                    : 'Not specified'
                            }
                        />
                        <Detail label="Available from" value={formatDate(listing.available_from)} />
                        <Detail label="Available until" value={formatDate(listing.available_until)} />
                    </div>

                    {listing.material_properties &&
                        Object.keys(listing.material_properties).length > 0 && (
                            <div className="mt-8">
                                <p className="text-xs font-semibold uppercase tracking-wider text-[#817969]">
                                    Material properties
                                </p>
                                <dl className="mt-3 grid gap-3 sm:grid-cols-2">
                                    {Object.entries(listing.material_properties).map(
                                        ([key, value]) => (
                                            <div
                                                key={key}
                                                className="rounded-lg border border-[#E6DCC8] bg-[#FAF7F0] px-4 py-3"
                                            >
                                                <dt className="text-xs font-semibold uppercase tracking-wider text-[#817969]">
                                                    {key}
                                                </dt>
                                                <dd className="mt-1 text-sm text-[#493F35]">
                                                    {typeof value === 'string' ||
                                                    typeof value === 'number'
                                                        ? String(value)
                                                        : JSON.stringify(value)}
                                                </dd>
                                            </div>
                                        ),
                                    )}
                                </dl>
                            </div>
                        )}
                </section>

                <Link
                    href={route('materials.index')}
                    className="inline-flex text-sm font-semibold text-[#355B3E] hover:text-[#78915D]"
                >
                    Back to listings
                </Link>
            </div>

            <Modal
                show={confirmingArchive}
                onClose={() => setConfirmingArchive(false)}
                maxWidth="md"
            >
                <div className="p-6">
                    <h2 className="text-lg font-semibold text-[#493F35]">
                        Archive this listing?
                    </h2>
                    <p className="mt-2 text-sm leading-6 text-[#817969]">
                        The listing will be marked as archived and kept for your
                        records. Related matching history will be preserved.
                    </p>
                    <div className="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => setConfirmingArchive(false)}
                            className="rounded-lg border border-[#E6DCC8] px-4 py-2 text-sm font-medium text-[#493F35] hover:bg-[#FAF7F0]"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            disabled={archiving}
                            onClick={archiveListing}
                            className="rounded-lg bg-[#875C49] px-4 py-2 text-sm font-semibold text-white hover:bg-[#6F4B3B] disabled:opacity-60"
                        >
                            {archiving ? 'Archiving...' : 'Archive listing'}
                        </button>
                    </div>
                </div>
            </Modal>
        </AuthenticatedLayout>
    );
}
