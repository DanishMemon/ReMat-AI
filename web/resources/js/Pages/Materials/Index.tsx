import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FeaturedImageThumb from '@/Components/FeaturedImageThumb';
import Modal from '@/Components/Modal';
import TableActionsMenu, {
    ArchiveIcon,
    EditIcon,
    MatchesIcon,
    ViewIcon,
} from '@/Components/TableActionsMenu';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import FlashMessages from './FlashMessages';

type MaterialCategory = {
    id: number;
    name: string;
    parent_id: number | null;
};

type MaterialListing = {
    id: number;
    title: string;
    material_name: string;
    quantity: string | number;
    unit: string;
    condition: string | null;
    price_per_unit: string | number | null;
    currency: string;
    exchange_allowed: boolean;
    city: string;
    status: 'active' | 'reserved' | 'completed' | 'archived';
    featured_image_url: string | null;
    available_from: string | null;
    available_until: string | null;
    material_category: MaterialCategory | null;
    matches_count: number;
    created_at: string;
};

type PaginatedListings = {
    data: MaterialListing[];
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
    listings: PaginatedListings;
    categories: MaterialCategory[];
    filters: Filters;
    counts: {
        total: number;
        active: number;
    };
};

const statusStyles: Record<MaterialListing['status'], string> = {
    active: 'bg-[#E9EFE3] text-[#355B3E]',
    reserved: 'bg-[#F5EBD5] text-[#80652E]',
    completed: 'bg-[#E8E5DF] text-[#493F35]',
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

export default function Index({ listings, categories, filters, counts }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [category, setCategory] = useState(filters.category ?? '');
    const [listingToArchive, setListingToArchive] = useState<MaterialListing | null>(null);
    const [archiving, setArchiving] = useState(false);

    const listingItems = listings.data;
    const hasFilters = Boolean(filters.search || filters.status || filters.category);
    const total = counts.total;
    const activeCount = counts.active;

    const applyFilters = (event?: FormEvent) => {
        event?.preventDefault();

        router.get(
            route('materials.index'),
            {
                search: search || undefined,
                status: status || undefined,
                category: category || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const archiveListing = () => {
        if (!listingToArchive) {
            return;
        }

        setArchiving(true);
        router.patch(
            route('materials.archive', listingToArchive.id),
            {},
            {
                onFinish: () => {
                    setArchiving(false);
                    setListingToArchive(null);
                },
            },
        );
    };

    return (
        <AuthenticatedLayout>
            <Head title="Material Listings" />

            <div className="mx-auto max-w-7xl space-y-7">
                <FlashMessages />

                <section className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                            Your materials
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                            Material Listings
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-6 text-[#817969]">
                            Make surplus materials available for reuse and
                            discover new opportunities for your business.
                        </p>
                    </div>

                    <Link
                        href={route('materials.create')}
                        className="inline-flex items-center justify-center rounded-lg bg-[#355B3E] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#29482F]"
                    >
                        <span className="mr-2 text-lg" aria-hidden="true">
                            +
                        </span>
                        Add material
                    </Link>
                </section>

                <section className="grid gap-4 sm:grid-cols-3">
                    <div className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                        <p className="text-sm font-medium text-[#817969]">
                            Total listings
                        </p>
                        <p className="mt-3 text-3xl font-semibold text-[#355B3E]">
                            {total}
                        </p>
                    </div>

                    <div className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                        <p className="text-sm font-medium text-[#817969]">
                            Available categories
                        </p>
                        <p className="mt-3 text-3xl font-semibold text-[#355B3E]">
                            {categories.length}
                        </p>
                    </div>

                    <div className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                        <p className="text-sm font-medium text-[#817969]">
                            Active listings
                        </p>
                        <p className="mt-3 text-3xl font-semibold text-[#355B3E]">
                            {activeCount}
                        </p>
                    </div>
                </section>

                <section className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                    <form
                        onSubmit={applyFilters}
                        className="grid gap-4 md:grid-cols-4"
                    >
                        <div className="md:col-span-2">
                            <label
                                htmlFor="search"
                                className="block text-sm font-medium text-[#493F35]"
                            >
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
                            <label
                                htmlFor="status"
                                className="block text-sm font-medium text-[#493F35]"
                            >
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
                                <option value="reserved">Reserved</option>
                                <option value="completed">Completed</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>

                        <div>
                            <label
                                htmlFor="category"
                                className="block text-sm font-medium text-[#493F35]"
                            >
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
                                        router.get(route('materials.index'));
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
                                Your surplus materials
                            </h2>
                            <p className="mt-1 text-sm text-[#817969]">
                                Manage the materials your business offers.
                            </p>
                        </div>

                        <span className="text-sm text-[#817969]">
                            {listings.total}{' '}
                            {listings.total === 1 ? 'listing' : 'listings'}
                            {hasFilters ? ' matching filters' : ''}
                        </span>
                    </div>

                    {listingItems.length === 0 ? (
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
                                    <path
                                        d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    />
                                    <path
                                        d="m4.5 7.8 7.5 4.4 7.5-4.4M12 12.2V21"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    />
                                </svg>
                            </div>

                            <h3 className="mt-5 text-lg font-semibold text-[#493F35]">
                                {hasFilters
                                    ? 'No listings match your filters'
                                    : 'No materials listed yet'}
                            </h3>
                            <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-[#817969]">
                                {hasFilters
                                    ? 'Try a different search term or clear the filters to see all of your listings.'
                                    : 'Have unused, excess, or leftover materials? Add your first listing to make them available to other businesses.'}
                            </p>

                            {!hasFilters && (
                                <Link
                                    href={route('materials.create')}
                                    className="mt-6 inline-flex items-center rounded-lg bg-[#355B3E] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#29482F]"
                                >
                                    Create your first listing
                                </Link>
                            )}
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-[#E6DCC8]">
                                <thead className="bg-[#FAF7F0]">
                                    <tr>
                                        {[
                                            'Material',
                                            'Category',
                                            'Quantity',
                                            'Condition',
                                            'Location',
                                            'Price / unit',
                                            'Exchange',
                                            'Availability',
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
                                    {listingItems.map((listing) => (
                                        <tr
                                            key={listing.id}
                                            className="transition hover:bg-[#FAF7F0]/70"
                                        >
                                            <td className="px-6 py-4">
                                                <div className="flex items-center gap-3">
                                                    <FeaturedImageThumb
                                                        src={listing.featured_image_url}
                                                        alt={listing.title}
                                                    />
                                                    <div>
                                                        <p className="font-medium text-[#493F35]">
                                                            {listing.title}
                                                        </p>
                                                        <p className="mt-1 text-xs text-[#817969]">
                                                            {listing.material_name}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>

                                            <td className="px-6 py-4 text-sm text-[#493F35]">
                                                {listing.material_category?.name ??
                                                    'Uncategorized'}
                                            </td>

                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-[#493F35]">
                                                {listing.quantity} {listing.unit}
                                            </td>

                                            <td className="px-6 py-4 text-sm text-[#493F35]">
                                                {listing.condition ?? '—'}
                                            </td>

                                            <td className="px-6 py-4 text-sm text-[#493F35]">
                                                {listing.city}
                                            </td>

                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-[#493F35]">
                                                {listing.price_per_unit == null
                                                    ? listing.exchange_allowed
                                                        ? 'Exchange'
                                                        : 'Contact for price'
                                                    : `${listing.currency} ${listing.price_per_unit}`}
                                            </td>

                                            <td className="px-6 py-4 text-sm text-[#493F35]">
                                                {listing.exchange_allowed ? 'Yes' : 'No'}
                                            </td>

                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-[#493F35]">
                                                {formatDate(listing.available_from)} –{' '}
                                                {formatDate(listing.available_until)}
                                            </td>

                                            <td className="px-6 py-4">
                                                <span
                                                    className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize ${statusStyles[listing.status]}`}
                                                >
                                                    {listing.status}
                                                </span>
                                            </td>

                                            <td className="px-6 py-4 text-sm">
                                                <TableActionsMenu
                                                    label={`Actions for ${listing.title}`}
                                                    actions={[
                                                        {
                                                            label: 'View',
                                                            href: route('materials.show', listing.id),
                                                            icon: <ViewIcon />,
                                                        },
                                                        {
                                                            label: `View matches (${listing.matches_count ?? 0})`,
                                                            href: route('matches.index', {
                                                                listing_id: listing.id,
                                                            }),
                                                            icon: <MatchesIcon />,
                                                        },
                                                        {
                                                            label: 'Edit',
                                                            href: route('materials.edit', listing.id),
                                                            icon: <EditIcon />,
                                                        },
                                                        ...(listing.status !== 'archived'
                                                            ? [
                                                                  {
                                                                      label: 'Archive',
                                                                      icon: <ArchiveIcon />,
                                                                      tone: 'danger' as const,
                                                                      onClick: () =>
                                                                          setListingToArchive(listing),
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

                    {listings.last_page > 1 && (
                        <div className="flex items-center justify-between border-t border-[#E6DCC8] px-6 py-4">
                            <p className="text-sm text-[#817969]">
                                Page {listings.current_page} of {listings.last_page}
                            </p>

                            <div className="flex gap-2">
                                <button
                                    type="button"
                                    disabled={!listings.prev_page_url}
                                    onClick={() =>
                                        listings.prev_page_url &&
                                        router.visit(listings.prev_page_url)
                                    }
                                    className="rounded-lg border border-[#E6DCC8] px-3 py-2 text-sm font-medium text-[#493F35] transition hover:bg-[#FAF7F0] disabled:cursor-not-allowed disabled:opacity-40"
                                >
                                    Previous
                                </button>

                                <button
                                    type="button"
                                    disabled={!listings.next_page_url}
                                    onClick={() =>
                                        listings.next_page_url &&
                                        router.visit(listings.next_page_url)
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
                show={listingToArchive !== null}
                onClose={() => setListingToArchive(null)}
                maxWidth="md"
            >
                <div className="p-6">
                    <h2 className="text-lg font-semibold text-[#493F35]">
                        Archive this listing?
                    </h2>
                    <p className="mt-2 text-sm leading-6 text-[#817969]">
                        {listingToArchive
                            ? `"${listingToArchive.title}" will be marked as archived and kept for your records.`
                            : 'This listing will be marked as archived and kept for your records.'}
                    </p>
                    <div className="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => setListingToArchive(null)}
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
