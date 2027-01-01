import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import MaterialImageGallery from '@/Components/MaterialImageGallery';
import Modal from '@/Components/Modal';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import FlashMessages from '../Materials/FlashMessages';

type MaterialCategory = {
    id: number;
    name: string;
    parent_id: number | null;
};

type MaterialRequirement = {
    id: number;
    title: string;
    description: string;
    material_name: string | null;
    required_properties: Record<string, unknown> | null;
    quantity: string | number;
    unit: string;
    max_price_per_unit: string | number | null;
    currency: string;
    acceptable_conditions: string[] | null;
    exchange_accepted: boolean;
    city: string;
    country_code: string | null;
    maximum_distance_km: string | number | null;
    needed_by: string | null;
    status: 'active' | 'fulfilled' | 'cancelled' | 'archived';
    featured_image_url: string | null;
    gallery_image_urls: { path: string; url: string }[];
    material_category: MaterialCategory | null;
    matches_count: number;
};

type Props = {
    requirement: MaterialRequirement;
};

const statusStyles: Record<MaterialRequirement['status'], string> = {
    active: 'bg-[#E9EFE3] text-[#355B3E]',
    fulfilled: 'bg-[#E8E5DF] text-[#493F35]',
    cancelled: 'bg-[#F3E8E2] text-[#875C49]',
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

export default function Show({ requirement }: Props) {
    const [confirmingCancel, setConfirmingCancel] = useState(false);
    const [cancelling, setCancelling] = useState(false);
    const canEdit = requirement.status === 'active' || requirement.status === 'fulfilled';
    const canCancel = requirement.status === 'active';

    const cancelRequirement = () => {
        setCancelling(true);
        router.patch(
            route('requirements.cancel', requirement.id),
            {},
            {
                onFinish: () => {
                    setCancelling(false);
                    setConfirmingCancel(false);
                },
            },
        );
    };

    return (
        <AuthenticatedLayout>
            <Head title={requirement.title} />

            <div className="mx-auto max-w-5xl space-y-6">
                <FlashMessages />

                <section className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                            Material requirement
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                            {requirement.title}
                        </h1>
                        <p className="mt-2 text-sm text-[#817969]">
                            {requirement.material_name ?? 'Material not specified'}
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link
                            href={route('matches.index', { requirement_id: requirement.id })}
                            className="inline-flex items-center rounded-lg border border-[#E6DCC8] bg-white px-4 py-2.5 text-sm font-semibold text-[#355B3E] transition hover:bg-[#FAF7F0]"
                        >
                            View matches ({requirement.matches_count ?? 0})
                        </Link>
                        {canEdit && (
                            <Link
                                href={route('requirements.edit', requirement.id)}
                                className="inline-flex items-center rounded-lg bg-[#355B3E] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#29482F]"
                            >
                                Edit
                            </Link>
                        )}
                        {canCancel && (
                            <button
                                type="button"
                                onClick={() => setConfirmingCancel(true)}
                                className="inline-flex items-center rounded-lg border border-[#E6DCC8] bg-white px-4 py-2.5 text-sm font-semibold text-[#875C49] transition hover:bg-[#FAF7F0]"
                            >
                                Cancel
                            </button>
                        )}
                    </div>
                </section>

                <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
                    <div className="mb-6 flex flex-wrap items-center gap-3">
                        <span
                            className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize ${statusStyles[requirement.status]}`}
                        >
                            {requirement.status}
                        </span>
                        <span className="text-sm text-[#817969]">
                            {requirement.material_category?.name ?? 'Uncategorized'}
                        </span>
                    </div>

                    <MaterialImageGallery
                        featuredImageUrl={requirement.featured_image_url}
                        galleryImages={requirement.gallery_image_urls}
                        title={requirement.title}
                    />

                    <p className="text-sm leading-6 text-[#493F35]">{requirement.description}</p>

                    <div className="mt-8 grid gap-5 sm:grid-cols-2">
                        <Detail
                            label="Quantity"
                            value={`${requirement.quantity} ${requirement.unit}`}
                        />
                        <Detail
                            label="Maximum price"
                            value={
                                requirement.max_price_per_unit == null
                                    ? 'Not specified'
                                    : `${requirement.currency} ${requirement.max_price_per_unit}`
                            }
                        />
                        <Detail
                            label="Acceptable conditions"
                            value={
                                requirement.acceptable_conditions?.length
                                    ? requirement.acceptable_conditions.join(', ')
                                    : 'Any condition'
                            }
                        />
                        <Detail
                            label="Exchange"
                            value={requirement.exchange_accepted ? 'Accepted' : 'Not accepted'}
                        />
                        <Detail
                            label="Location"
                            value={[requirement.city, requirement.country_code]
                                .filter(Boolean)
                                .join(', ')}
                        />
                        <Detail
                            label="Maximum distance"
                            value={
                                requirement.maximum_distance_km == null
                                    ? 'Not specified'
                                    : `${requirement.maximum_distance_km} km`
                            }
                        />
                        <Detail label="Needed by" value={formatDate(requirement.needed_by)} />
                    </div>

                    {requirement.required_properties &&
                        Object.keys(requirement.required_properties).length > 0 && (
                            <div className="mt-8">
                                <p className="text-xs font-semibold uppercase tracking-wider text-[#817969]">
                                    Required properties
                                </p>
                                <dl className="mt-3 grid gap-3 sm:grid-cols-2">
                                    {Object.entries(requirement.required_properties).map(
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
                    href={route('requirements.index')}
                    className="inline-flex text-sm font-semibold text-[#355B3E] hover:text-[#78915D]"
                >
                    Back to requirements
                </Link>
            </div>

            <Modal
                show={confirmingCancel}
                onClose={() => setConfirmingCancel(false)}
                maxWidth="md"
            >
                <div className="p-6">
                    <h2 className="text-lg font-semibold text-[#493F35]">
                        Cancel this requirement?
                    </h2>
                    <p className="mt-2 text-sm leading-6 text-[#817969]">
                        The requirement will be marked as cancelled and kept for
                        your records. Related matching history will be preserved.
                    </p>
                    <div className="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => setConfirmingCancel(false)}
                            className="rounded-lg border border-[#E6DCC8] px-4 py-2 text-sm font-medium text-[#493F35] hover:bg-[#FAF7F0]"
                        >
                            Keep requirement
                        </button>
                        <button
                            type="button"
                            disabled={cancelling}
                            onClick={cancelRequirement}
                            className="rounded-lg bg-[#875C49] px-4 py-2 text-sm font-semibold text-white hover:bg-[#6F4B3B] disabled:opacity-60"
                        >
                            {cancelling ? 'Cancelling...' : 'Cancel requirement'}
                        </button>
                    </div>
                </div>
            </Modal>
        </AuthenticatedLayout>
    );
}
