import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FeaturedImageThumb from '@/Components/FeaturedImageThumb';
import Modal from '@/Components/Modal';
import TableActionsMenu, {
    CancelIcon,
    EditIcon,
    MatchesIcon,
    ViewIcon,
} from '@/Components/TableActionsMenu';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import FlashMessages from '../Materials/FlashMessages';

type MaterialCategory = {
    id: number;
    name: string;
    parent_id: number | null;
};

type MaterialRequirement = {
    id: number;
    title: string;
    material_name: string | null;
    quantity: string | number;
    unit: string;
    max_price_per_unit: string | number | null;
    currency: string;
    acceptable_conditions: string[] | null;
    exchange_accepted: boolean;
    city: string;
    needed_by: string | null;
    status: 'active' | 'fulfilled' | 'cancelled' | 'archived';
    featured_image_url: string | null;
    material_category: MaterialCategory | null;
    matches_count: number;
};

type PaginatedRequirements = {
    data: MaterialRequirement[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    total: number;
};

type Filters = {
    search: string;
    status: string;
    category: string;
};

type Props = {
    requirements: PaginatedRequirements;
    categories: MaterialCategory[];
    filters: Filters;
    counts: {
        total: number;
        active: number;
    };
};

const statusStyles: Record<MaterialRequirement['status'], string> = {
    active: 'bg-[#E9EFE3] text-[#355B3E]',
    fulfilled: 'bg-[#E8E5DF] text-[#493F35]',
    cancelled: 'bg-[#F3E8E2] text-[#875C49]',
    archived: 'bg-[#F3E8E2] text-[#875C49]',
};

function formatDate(value: string | null): string {
    return value ? value.slice(0, 10) : '—';
}

function categoryLabel(category: MaterialCategory, categories: MaterialCategory[]): string {
    if (!category.parent_id) {
        return category.name;
    }

    const parent = categories.find((item) => item.id === category.parent_id);

    return parent ? `${parent.name} / ${category.name}` : category.name;
}

export default function Index({ requirements, categories, filters, counts }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [category, setCategory] = useState(filters.category ?? '');
    const [requirementToCancel, setRequirementToCancel] =
        useState<MaterialRequirement | null>(null);
    const [cancelling, setCancelling] = useState(false);

    const requirementItems = requirements.data;
    const hasFilters = Boolean(filters.search || filters.status || filters.category);

    const applyFilters = (event?: FormEvent) => {
        event?.preventDefault();

        router.get(
            route('requirements.index'),
            {
                search: search || undefined,
                status: status || undefined,
                category: category || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const cancelRequirement = () => {
        if (!requirementToCancel) {
            return;
        }

        setCancelling(true);
        router.patch(
            route('requirements.cancel', requirementToCancel.id),
            {},
            {
                onFinish: () => {
                    setCancelling(false);
                    setRequirementToCancel(null);
                },
            },
        );
    };

    return (
        <AuthenticatedLayout>
            <Head title="Material Requirements" />

            <div className="mx-auto max-w-7xl space-y-7">
                <FlashMessages />

                <section className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                            Your requirements
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                            Material Requirements
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-6 text-[#817969]">
                            Record the materials your business needs to purchase,
                            exchange, or source from other businesses.
                        </p>
                    </div>

                    <Link
                        href={route('requirements.create')}
                        className="inline-flex items-center justify-center rounded-lg bg-[#355B3E] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#29482F]"
                    >
                        <span className="mr-2 text-lg" aria-hidden="true">
                            +
                        </span>
                        Add requirement
                    </Link>
                </section>

                <section className="grid gap-4 sm:grid-cols-3">
                    <div className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                        <p className="text-sm font-medium text-[#817969]">Total requirements</p>
                        <p className="mt-3 text-3xl font-semibold text-[#355B3E]">{counts.total}</p>
                    </div>

                    <div className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                        <p className="text-sm font-medium text-[#817969]">Available categories</p>
                        <p className="mt-3 text-3xl font-semibold text-[#355B3E]">
                            {categories.length}
                        </p>
                    </div>

                    <div className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                        <p className="text-sm font-medium text-[#817969]">Active requirements</p>
                        <p className="mt-3 text-3xl font-semibold text-[#355B3E]">{counts.active}</p>
                    </div>
                </section>

                <section className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                    <form onSubmit={applyFilters} className="grid gap-4 md:grid-cols-4">
                        <div className="md:col-span-2">
                            <label htmlFor="search" className="block text-sm font-medium text-[#493F35]">
                                Search
                            </label>
                            <input
                                id="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search title, material, or description"
                                className="mt-1 block w-full rounded-lg border border-[#D8D2C5] bg-white px-3 py-2.5 text-sm text-[#493F35] shadow-sm outline-none transition focus:border-[#355B3E] focus:ring-2 focus:ring-[#A3B18A]/40"
                            />
                        </div>

                        <div>
                            <label htmlFor="status" className="block text-sm font-medium text-[#493F35]">
                                Status
                            </label>
                            <select
                                id="status"
                                value={status}
                                onChange={(e) => setStatus(e.target.value)}
                                className="mt-1 block w-full rounded-lg border border-[#D8D2C5] bg-white px-3 py-2.5 text-sm text-[#493F35] shadow-sm outline-none transition focus:border-[#355B3E] focus:ring-2 focus:ring-[#A3B18A]/40"
                            >
                                <option value="">All statuses</option>
                                <option value="active">Active</option>
                                <option value="fulfilled">Fulfilled</option>
                                <option value="cancelled">Cancelled</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>

                        <div>
                            <label htmlFor="category" className="block text-sm font-medium text-[#493F35]">
                                Category
                            </label>
                            <select
                                id="category"
                                value={category}
                                onChange={(e) => setCategory(e.target.value)}
                                className="mt-1 block w-full rounded-lg border border-[#D8D2C5] bg-white px-3 py-2.5 text-sm text-[#493F35] shadow-sm outline-none transition focus:border-[#355B3E] focus:ring-2 focus:ring-[#A3B18A]/40"
                            >
                                <option value="">All categories</option>
                                {categories.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {categoryLabel(item, categories)}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="flex items-end gap-2 md:col-span-4">
                            <button
                                type="submit"
                                className="rounded-lg bg-[#355B3E] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#29482F]"
                            >
                                Apply filters
                            </button>
                            {hasFilters && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        setStatus('');
                                        setCategory('');
                                        router.get(route('requirements.index'));
                                    }}
                                    className="rounded-lg border border-[#E6DCC8] px-4 py-2.5 text-sm font-medium text-[#493F35] transition hover:bg-[#FAF7F0]"
                                >
                                    Clear
                                </button>
                            )}
                        </div>
                    </form>
                </section>

                <section className="overflow-hidden rounded-xl border border-[#E6DCC8] bg-white">
                    <div className="flex flex-col gap-1 border-b border-[#E6DCC8] px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 className="text-base font-semibold text-[#493F35]">
                                Your material needs
                            </h2>
                            <p className="mt-1 text-sm text-[#817969]">
                                Manage the materials your business is looking for.
                            </p>
                        </div>

                        <span className="text-sm text-[#817969]">
                            {requirements.total}{' '}
                            {requirements.total === 1 ? 'requirement' : 'requirements'}
                            {hasFilters ? ' matching filters' : ''}
                        </span>
                    </div>

                    {requirementItems.length === 0 ? (
                        <div className="px-6 py-16 text-center">
                            <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#E9EFE3] text-[#355B3E]">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.6"
                                    className="h-7 w-7"
                                    aria-hidden="true"
                                >
                                    <circle cx="10.5" cy="10.5" r="6.5" />
                                    <path d="m16 16 4.5 4.5" />
                                </svg>
                            </div>

                            <h3 className="mt-5 text-lg font-semibold text-[#493F35]">
                                {hasFilters
                                    ? 'No requirements match your filters'
                                    : 'No requirements yet'}
                            </h3>
                            <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-[#817969]">
                                {hasFilters
                                    ? 'Try a different search term or clear the filters to see all of your requirements.'
                                    : 'Describe the materials your business needs so they can later be matched with surplus listings.'}
                            </p>

                            {!hasFilters && (
                                <Link
                                    href={route('requirements.create')}
                                    className="mt-6 inline-flex items-center rounded-lg bg-[#355B3E] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#29482F]"
                                >
                                    Create your first requirement
                                </Link>
                            )}
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-[#E6DCC8]">
                                <thead className="bg-[#FAF7F0]">
                                    <tr>
                                        {[
                                            'Requirement',
                                            'Category',
                                            'Quantity',
                                            'Max price',
                                            'Conditions',
                                            'City',
                                            'Exchange',
                                            'Needed by',
                                            'Status',
                                            'Actions',
                                        ].map((heading) => (
                                            <th
                                                key={heading}
                                                className="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-[#817969]"
                                            >
                                                {heading}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>

                                <tbody className="divide-y divide-[#F0E9DE]">
                                    {requirementItems.map((requirement) => (
                                        <tr
                                            key={requirement.id}
                                            className="transition hover:bg-[#FAF7F0]/70"
                                        >
                                            <td className="px-6 py-4">
                                                <div className="flex items-center gap-3">
                                                    <FeaturedImageThumb
                                                        src={requirement.featured_image_url}
                                                        alt={requirement.title}
                                                    />
                                                    <div>
                                                        <p className="font-medium text-[#493F35]">
                                                            {requirement.title}
                                                        </p>
                                                        <p className="mt-1 text-xs text-[#817969]">
                                                            {requirement.material_name ?? '—'}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-6 py-4 text-sm text-[#493F35]">
                                                {requirement.material_category?.name ??
                                                    'Uncategorized'}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-[#493F35]">
                                                {requirement.quantity} {requirement.unit}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-[#493F35]">
                                                {requirement.max_price_per_unit == null
                                                    ? 'Flexible'
                                                    : `${requirement.currency} ${requirement.max_price_per_unit}`}
                                            </td>
                                            <td className="px-6 py-4 text-sm text-[#493F35]">
                                                {requirement.acceptable_conditions?.length
                                                    ? requirement.acceptable_conditions.join(', ')
                                                    : 'Any'}
                                            </td>
                                            <td className="px-6 py-4 text-sm text-[#493F35]">
                                                {requirement.city}
                                            </td>
                                            <td className="px-6 py-4 text-sm text-[#493F35]">
                                                {requirement.exchange_accepted ? 'Yes' : 'No'}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-[#493F35]">
                                                {formatDate(requirement.needed_by)}
                                            </td>
                                            <td className="px-6 py-4">
                                                <span
                                                    className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize ${statusStyles[requirement.status]}`}
                                                >
                                                    {requirement.status}
                                                </span>
                                            </td>
                                            <td className="px-6 py-4 text-sm">
                                                <TableActionsMenu
                                                    label={`Actions for ${requirement.title}`}
                                                    actions={[
                                                        {
                                                            label: 'View',
                                                            href: route(
                                                                'requirements.show',
                                                                requirement.id,
                                                            ),
                                                            icon: <ViewIcon />,
                                                        },
                                                        {
                                                            label: `View matches (${requirement.matches_count ?? 0})`,
                                                            href: route('matches.index', {
                                                                requirement_id: requirement.id,
                                                            }),
                                                            icon: <MatchesIcon />,
                                                        },
                                                        ...(requirement.status === 'active' ||
                                                        requirement.status === 'fulfilled'
                                                            ? [
                                                                  {
                                                                      label: 'Edit',
                                                                      href: route(
                                                                          'requirements.edit',
                                                                          requirement.id,
                                                                      ),
                                                                      icon: <EditIcon />,
                                                                  },
                                                              ]
                                                            : []),
                                                        ...(requirement.status === 'active'
                                                            ? [
                                                                  {
                                                                      label: 'Cancel',
                                                                      icon: <CancelIcon />,
                                                                      tone: 'danger' as const,
                                                                      onClick: () =>
                                                                          setRequirementToCancel(
                                                                              requirement,
                                                                          ),
                                                                  },
                                                              ]
                                                            : []),
                                                    ]}
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {requirements.last_page > 1 && (
                        <div className="flex items-center justify-between border-t border-[#E6DCC8] px-6 py-4">
                            <p className="text-sm text-[#817969]">
                                Page {requirements.current_page} of {requirements.last_page}
                            </p>

                            <div className="flex gap-2">
                                <button
                                    type="button"
                                    disabled={!requirements.prev_page_url}
                                    onClick={() =>
                                        requirements.prev_page_url &&
                                        router.visit(requirements.prev_page_url)
                                    }
                                    className="rounded-lg border border-[#E6DCC8] px-3 py-2 text-sm font-medium text-[#493F35] transition hover:bg-[#FAF7F0] disabled:cursor-not-allowed disabled:opacity-40"
                                >
                                    Previous
                                </button>
                                <button
                                    type="button"
                                    disabled={!requirements.next_page_url}
                                    onClick={() =>
                                        requirements.next_page_url &&
                                        router.visit(requirements.next_page_url)
                                    }
                                    className="rounded-lg border border-[#E6DCC8] px-3 py-2 text-sm font-medium text-[#493F35] transition hover:bg-[#FAF7F0] disabled:cursor-not-allowed disabled:opacity-40"
                                >
                                    Next
                                </button>
                            </div>
                        </div>
                    )}
                </section>
            </div>

            <Modal
                show={requirementToCancel !== null}
                onClose={() => setRequirementToCancel(null)}
                maxWidth="md"
            >
                <div className="p-6">
                    <h2 className="text-lg font-semibold text-[#493F35]">
                        Cancel this requirement?
                    </h2>
                    <p className="mt-2 text-sm leading-6 text-[#817969]">
                        {requirementToCancel
                            ? `"${requirementToCancel.title}" will be marked as cancelled and kept for your records.`
                            : 'This requirement will be marked as cancelled and kept for your records.'}
                    </p>
                    <div className="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => setRequirementToCancel(null)}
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
