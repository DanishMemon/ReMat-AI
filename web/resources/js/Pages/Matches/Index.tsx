import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import TableActionsMenu, { ViewIcon } from '@/Components/TableActionsMenu';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import FlashMessages from '../Materials/FlashMessages';

type MatchRecord = {
    id: number;
    status: 'suggested' | 'accepted' | 'rejected' | 'expired';
    final_score: string | number;
    semantic_similarity: string | number | null;
    compatibility_score: string | number | null;
    location_score: string | number | null;
    price_score: string | number | null;
    generated_at: string | null;
    material_listing: {
        id: number;
        title: string;
        material_name: string;
        city: string;
        business_profile?: { business_name: string } | null;
    } | null;
    material_requirement: {
        id: number;
        title: string;
        material_name: string | null;
        city: string;
        business_profile?: { business_name: string } | null;
    } | null;
};

type PaginatedMatches = {
    data: MatchRecord[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    total: number;
};

const emptyMatches: PaginatedMatches = {
    data: [],
    current_page: 1,
    last_page: 1,
    prev_page_url: null,
    next_page_url: null,
    total: 0,
};

type Props = {
    requirementMatches: PaginatedMatches;
    listingMatches: PaginatedMatches;
    filters: {
        status: string;
        listing_id: number | null;
        requirement_id: number | null;
        listing_title: string | null;
        requirement_title: string | null;
    };
    counts: { total: number; suggested: number };
    generation: {
        has_generated: boolean;
        active_listings: number;
        active_requirements: number;
    };
};

const statusStyles: Record<MatchRecord['status'], string> = {
    suggested: 'bg-[#E9EFE3] text-[#355B3E]',
    accepted: 'bg-[#E8E5DF] text-[#493F35]',
    rejected: 'bg-[#F3E8E2] text-[#875C49]',
    expired: 'bg-[#F5EBD5] text-[#80652E]',
};

function formatScore(value: string | number | null): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return Number(value).toFixed(2);
}

function formatDate(value: string | null): string {
    return value ? value.slice(0, 10) : '—';
}

function MatchTable({
    title,
    description,
    matches,
    emptyTitle,
    emptyDescription,
}: {
    title: string;
    description: string;
    matches: PaginatedMatches;
    emptyTitle: string;
    emptyDescription: string;
}) {
    const rows = matches?.data ?? [];
    const total = matches?.total ?? 0;
    const currentPage = matches?.current_page ?? 1;
    const lastPage = matches?.last_page ?? 1;
    const prevPageUrl = matches?.prev_page_url ?? null;
    const nextPageUrl = matches?.next_page_url ?? null;

    return (
        <section className="overflow-hidden rounded-2xl border border-[#E6DCC8] bg-white shadow-sm">
            <div className="flex items-center justify-between border-b border-[#E6DCC8] px-6 py-4">
                <div>
                    <h2 className="text-lg font-semibold text-[#493F35]">{title}</h2>
                    <p className="mt-1 text-sm text-[#817969]">{description}</p>
                </div>
                <span className="text-sm text-[#817969]">
                    {total} {total === 1 ? 'match' : 'matches'}
                </span>
            </div>

            {rows.length === 0 ? (
                <div className="px-6 py-16 text-center">
                    <h3 className="text-lg font-semibold text-[#493F35]">{emptyTitle}</h3>
                    <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-[#817969]">
                        {emptyDescription}
                    </p>
                </div>
            ) : (
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-[#E6DCC8]">
                        <thead className="bg-[#FAF7F0]">
                            <tr>
                                {[
                                    'Listing',
                                    'Requirement',
                                    'Score',
                                    'Semantic',
                                    'Compatibility',
                                    'Status',
                                    'Generated',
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
                            {rows.map((match) => (
                                <tr key={match.id}>
                                    <td className="px-6 py-4 text-sm text-[#493F35]">
                                        <p className="font-semibold">{match.material_listing?.title}</p>
                                        <p className="text-[#817969]">
                                            {match.material_listing?.material_name} · {match.material_listing?.city}
                                        </p>
                                    </td>
                                    <td className="px-6 py-4 text-sm text-[#493F35]">
                                        <p className="font-semibold">{match.material_requirement?.title}</p>
                                        <p className="text-[#817969]">
                                            {match.material_requirement?.material_name ?? 'Material not specified'} · {match.material_requirement?.city}
                                        </p>
                                    </td>
                                    <td className="px-6 py-4 text-sm font-semibold text-[#355B3E]">
                                        {formatScore(match.final_score)}
                                    </td>
                                    <td className="px-6 py-4 text-sm text-[#493F35]">
                                        {formatScore(match.semantic_similarity)}
                                    </td>
                                    <td className="px-6 py-4 text-sm text-[#493F35]">
                                        {formatScore(match.compatibility_score)}
                                    </td>
                                    <td className="px-6 py-4">
                                        <span className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize ${statusStyles[match.status]}`}>
                                            {match.status}
                                        </span>
                                    </td>
                                    <td className="px-6 py-4 text-sm text-[#817969]">
                                        {formatDate(match.generated_at)}
                                    </td>
                                    <td className="px-6 py-4 text-sm">
                                        <TableActionsMenu
                                            label={`Actions for match ${match.id}`}
                                            actions={[
                                                {
                                                    label: 'View',
                                                    href: route('matches.show', match.id),
                                                    icon: <ViewIcon />,
                                                },
                                            ]}
                                        />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {lastPage > 1 && (
                <div className="flex items-center justify-between border-t border-[#E6DCC8] px-6 py-4">
                    <p className="text-sm text-[#817969]">
                        Page {currentPage} of {lastPage}
                    </p>
                    <div className="flex gap-2">
                        <button
                            type="button"
                            disabled={!prevPageUrl}
                            onClick={() => prevPageUrl && router.visit(prevPageUrl)}
                            className="rounded-lg border border-[#E6DCC8] px-3 py-2 text-sm font-medium text-[#493F35] transition hover:bg-[#FAF7F0] disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Previous
                        </button>
                        <button
                            type="button"
                            disabled={!nextPageUrl}
                            onClick={() => nextPageUrl && router.visit(nextPageUrl)}
                            className="rounded-lg border border-[#E6DCC8] px-3 py-2 text-sm font-medium text-[#493F35] transition hover:bg-[#FAF7F0] disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Next
                        </button>
                    </div>
                </div>
            )}
        </section>
    );
}

export default function Index({
    requirementMatches = emptyMatches,
    listingMatches = emptyMatches,
    filters,
    counts,
    generation,
}: Props) {
    const [status, setStatus] = useState(filters.status ?? '');
    const [generating, setGenerating] = useState(false);

    const scoped = Boolean(filters.listing_id || filters.requirement_id);
    const scopedTitle = filters.listing_title ?? filters.requirement_title;
    const filterQuery = {
        status: status || undefined,
        listing_id: filters.listing_id || undefined,
        requirement_id: filters.requirement_id || undefined,
    };

    const applyFilters = (event?: FormEvent) => {
        event?.preventDefault();

        router.get(route('matches.index'), filterQuery, { preserveState: true, replace: true });
    };

    const generateMatches = () => {
        setGenerating(true);
        router.post(
            route('matches.generate'),
            {},
            {
                onFinish: () => setGenerating(false),
            },
        );
    };

    const requirementEmptyTitle = !generation.has_generated
        ? 'No requirement matches have been generated yet'
        : filters.status
          ? 'No requirement matches match this filter'
          : 'No listing matches were found for your requirements';

    const listingEmptyTitle = !generation.has_generated
        ? 'No listing matches have been generated yet'
        : filters.status
          ? 'No listing matches match this filter'
          : 'No requirement matches were found for your listings';

    const emptyDescription = !generation.has_generated
        ? 'Generate matches to retrieve similar listings and requirements from stored embeddings.'
        : filters.status
          ? 'Try a different status filter to see other match decisions.'
          : 'The last generation run did not find compatible pairs for your current active records.';

    return (
        <AuthenticatedLayout>
            <Head title="Matches" />

            <div className="mx-auto max-w-7xl space-y-7">
                <FlashMessages />

                <section className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                            Explainable matching
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                            Matches
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-6 text-[#817969]">
                            {scoped && scopedTitle
                                ? `Showing matches for ${scopedTitle}. Scores are ranking estimates, not a guarantee that a transaction will succeed.`
                                : 'Review matches retrieved from listing and requirement embeddings. Scores are ranking estimates, not a guarantee that a transaction will succeed.'}
                        </p>
                        {scoped && (
                            <Link
                                href={route('matches.index')}
                                className="mt-3 inline-flex text-sm font-semibold text-[#355B3E] hover:text-[#78915D]"
                            >
                                Show all matches
                            </Link>
                        )}
                    </div>

                    <button
                        type="button"
                        onClick={generateMatches}
                        disabled={generating}
                        className="inline-flex items-center justify-center rounded-lg bg-[#355B3E] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#29482F] disabled:opacity-60"
                    >
                        {generating ? 'Generating matches...' : 'Generate matches'}
                    </button>
                </section>

                <section className="grid gap-4 sm:grid-cols-3">
                    <div className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                        <p className="text-sm font-medium text-[#817969]">Total matches</p>
                        <p className="mt-3 text-3xl font-semibold text-[#355B3E]">{counts.total}</p>
                    </div>
                    <div className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                        <p className="text-sm font-medium text-[#817969]">Suggested matches</p>
                        <p className="mt-3 text-3xl font-semibold text-[#355B3E]">{counts.suggested}</p>
                    </div>
                    <div className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                        <p className="text-sm font-medium text-[#817969]">Your active records</p>
                        <p className="mt-3 text-sm leading-6 text-[#493F35]">
                            {generation.active_listings} listings · {generation.active_requirements} requirements
                        </p>
                    </div>
                </section>

                <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm">
                    <form onSubmit={applyFilters} className="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div className="sm:w-64">
                            <label htmlFor="status" className="text-sm font-medium text-[#493F35]">
                                Status
                            </label>
                            <select
                                id="status"
                                value={status}
                                onChange={(event) => setStatus(event.target.value)}
                                className="mt-1 w-full rounded-lg border-[#E6DCC8] text-sm text-[#493F35] shadow-sm focus:border-[#A3B18A] focus:ring-[#A3B18A]"
                            >
                                <option value="">All statuses</option>
                                <option value="suggested">Suggested</option>
                                <option value="accepted">Accepted</option>
                                <option value="rejected">Rejected</option>
                                <option value="expired">Expired</option>
                            </select>
                        </div>
                        <button
                            type="submit"
                            className="rounded-lg border border-[#E6DCC8] px-4 py-2.5 text-sm font-semibold text-[#355B3E] hover:bg-[#FAF7F0]"
                        >
                            Apply filters
                        </button>
                    </form>
                </section>

                {!filters.listing_id && (
                    <MatchTable
                        title="Matches for your requirements"
                        description="Listings from other businesses that ranked near your material requirements."
                        matches={requirementMatches}
                        emptyTitle={requirementEmptyTitle}
                        emptyDescription={emptyDescription}
                    />
                )}

                {!filters.requirement_id && (
                    <MatchTable
                        title="Matches for your listings"
                        description="Requirements from other businesses that ranked near your material listings."
                        matches={listingMatches}
                        emptyTitle={listingEmptyTitle}
                        emptyDescription={emptyDescription}
                    />
                )}
            </div>
        </AuthenticatedLayout>
    );
}
