import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';
import FlashMessages from './FlashMessages';

type SearchResult = {
    id: number;
    title: string;
    material_name: string;
    description: string;
    quantity: string | number;
    unit: string;
    condition: string | null;
    price_per_unit: string | number | null;
    currency: string;
    city: string;
    country_code: string | null;
    available_from: string | null;
    available_until: string | null;
    status: string;
    similarity: number;
    is_own: boolean;
    material_category: { id: number; name: string } | null;
    business_profile: {
        id: number;
        business_name: string;
        city: string | null;
        phone: string | null;
        email: string | null;
    } | null;
};

type Constraint = {
    value: string | number | null;
    strength: 'hard' | 'preference' | 'unknown';
};

type Extraction = {
    status: 'ok' | 'skipped' | 'failed';
    constraints: Record<string, Constraint>;
    message: string | null;
};

type Props = {
    query: string;
    results: SearchResult[];
    meetingRequirements?: SearchResult[];
    otherRelevant?: SearchResult[];
    extraction?: Extraction;
    error: string | null;
    disclaimer: string;
};

const PAGE_SIZE = 10;

function formatDate(value: string | null): string {
    return value ? value.slice(0, 10) : 'Not specified';
}

function lastPage(count: number): number {
    return Math.max(1, Math.ceil(count / PAGE_SIZE));
}

function pageItems(listings: SearchResult[], page: number): SearchResult[] {
    const start = (page - 1) * PAGE_SIZE;

    return listings.slice(start, start + PAGE_SIZE);
}

function Pagination({
    page,
    total,
    onPageChange,
}: {
    page: number;
    total: number;
    onPageChange: (page: number) => void;
}) {
    const pages = lastPage(total);

    if (pages <= 1) {
        return null;
    }

    return (
        <div className="flex items-center justify-between rounded-xl border border-[#E6DCC8] bg-white px-5 py-4">
            <p className="text-sm text-[#817969]">
                Page {page} of {pages}
            </p>
            <div className="flex gap-2">
                <button
                    type="button"
                    disabled={page <= 1}
                    onClick={() => onPageChange(page - 1)}
                    className="rounded-lg border border-[#E6DCC8] px-3 py-2 text-sm font-medium text-[#493F35] transition hover:bg-[#FAF7F0] disabled:cursor-not-allowed disabled:opacity-40"
                >
                    Previous
                </button>
                <button
                    type="button"
                    disabled={page >= pages}
                    onClick={() => onPageChange(page + 1)}
                    className="rounded-lg border border-[#E6DCC8] px-3 py-2 text-sm font-medium text-[#493F35] transition hover:bg-[#FAF7F0] disabled:cursor-not-allowed disabled:opacity-40"
                >
                    Next
                </button>
            </div>
        </div>
    );
}

function whatsappUrl(phone: string | null | undefined): string | null {
    if (!phone) {
        return null;
    }

    let digits = phone.replace(/\D/g, '');

    if (digits.startsWith('0')) {
        digits = `92${digits.slice(1)}`;
    }

    return digits === '' ? null : `https://wa.me/${digits}`;
}

function WhatsAppIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" aria-hidden="true" fill="currentColor">
            <path d="M12.04 2C6.58 2 2.15 6.4 2.15 11.83c0 1.74.46 3.44 1.34 4.94L2 22l5.39-1.41a10 10 0 0 0 4.65 1.18h.01c5.46 0 9.89-4.4 9.89-9.83C21.94 6.4 17.5 2 12.04 2Zm5.76 13.98c-.24.68-1.4 1.3-1.94 1.34-.5.04-1.12.06-1.81-.11-.42-.11-.95-.31-1.64-.6-2.89-1.25-4.77-4.16-4.92-4.35-.14-.2-1.18-1.57-1.18-3 0-1.42.75-2.12 1.01-2.41.27-.29.58-.36.78-.36h.56c.18 0 .42-.07.66.5.24.58.82 2 .89 2.15.07.14.12.31.02.5-.1.2-.14.31-.28.48-.14.16-.3.37-.42.5-.14.14-.28.29-.12.56.16.28.7 1.15 1.5 1.86 1.03.92 1.9 1.2 2.17 1.34.27.13.43.11.59-.07.16-.18.68-.79.86-1.06.18-.27.36-.22.61-.13.24.09 1.54.73 1.8.86.27.13.44.2.51.31.06.11.06.64-.18 1.32Z" />
        </svg>
    );
}

function EmailIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.8">
            <rect x="3.5" y="5.5" width="17" height="13" rx="2" />
            <path d="m4.5 7.5 7.5 6 7.5-6" />
        </svg>
    );
}

function ListingCard({ listing }: { listing: SearchResult }) {
    const phoneUrl = whatsappUrl(listing.business_profile?.phone);
    const email = listing.business_profile?.email;

    return (
        <article className="flex h-full flex-col rounded-xl border border-[#E6DCC8] bg-white p-4">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <div className="flex flex-wrap items-center gap-2">
                        <h3 className="text-base font-semibold text-[#355B3E]">{listing.title}</h3>
                        {listing.is_own && (
                            <span className="rounded-full bg-[#EFE3C4] px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide text-[#6B5424]">
                                Your listing
                            </span>
                        )}
                    </div>
                    <p className="mt-1 text-sm text-[#817969]">
                        {listing.material_name}
                        {listing.material_category ? ` · ${listing.material_category.name}` : ''}
                        {listing.business_profile ? ` · ${listing.business_profile.business_name}` : ''}
                    </p>
                </div>
                <p className="shrink-0 text-sm font-medium text-[#355B3E]">
                    {listing.similarity.toFixed(2)}
                </p>
            </div>
            <p className="mt-2 max-h-12 overflow-hidden text-sm leading-6 text-[#493F35]">{listing.description}</p>
            <dl className="mt-3 grid grid-cols-2 gap-2 text-sm text-[#493F35]">
                <div>
                    <dt className="text-[#817969]">Quantity</dt>
                    <dd>
                        {listing.quantity} {listing.unit}
                    </dd>
                </div>
                <div>
                    <dt className="text-[#817969]">Price</dt>
                    <dd>
                        {listing.price_per_unit === null
                            ? 'Not specified'
                            : `${listing.currency} ${listing.price_per_unit}`}
                    </dd>
                </div>
                <div>
                    <dt className="text-[#817969]">Condition</dt>
                    <dd>{listing.condition ?? 'Not specified'}</dd>
                </div>
                <div>
                    <dt className="text-[#817969]">Location</dt>
                    <dd>
                        {listing.city}
                        {listing.country_code ? `, ${listing.country_code}` : ''}
                    </dd>
                </div>
            </dl>
            <p className="mt-2 text-xs text-[#817969]">
                Available {formatDate(listing.available_from)} to {formatDate(listing.available_until)}
            </p>
            <div className="mt-auto flex flex-wrap gap-2 pt-4">
                {listing.business_profile && (
                    <Link
                        href={route('businesses.show', listing.business_profile.id)}
                        className="inline-flex items-center rounded-lg bg-[#355B3E] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#29482F]"
                    >
                        View Business
                    </Link>
                )}
                {phoneUrl ? (
                    <a
                        href={phoneUrl}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-1.5 rounded-lg border border-[#E6DCC8] px-3 py-2 text-xs font-semibold text-[#355B3E] transition hover:bg-[#FAF7F0]"
                    >
                        <WhatsAppIcon />
                        WhatsApp
                    </a>
                ) : (
                    <span className="inline-flex items-center gap-1.5 rounded-lg border border-[#E6DCC8] px-3 py-2 text-xs font-semibold text-[#817969] opacity-50">
                        <WhatsAppIcon />
                        WhatsApp
                    </span>
                )}
                {email ? (
                    <a
                        href={`mailto:${email}`}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-[#E6DCC8] px-3 py-2 text-xs font-semibold text-[#355B3E] transition hover:bg-[#FAF7F0]"
                    >
                        <EmailIcon />
                        Email
                    </a>
                ) : (
                    <span className="inline-flex items-center gap-1.5 rounded-lg border border-[#E6DCC8] px-3 py-2 text-xs font-semibold text-[#817969] opacity-50">
                        <EmailIcon />
                        Email
                    </span>
                )}
            </div>
        </article>
    );
}

function ResultSection({
    title,
    description,
    listings,
    empty,
    page,
    onPageChange,
}: {
    title: string;
    description: string;
    listings: SearchResult[];
    empty: string;
    page: number;
    onPageChange: (page: number) => void;
}) {
    const visible = pageItems(listings, page);

    return (
        <section className="space-y-4">
            <div>
                <h2 className="text-xl font-semibold text-[#355B3E]">{title}</h2>
                <p className="mt-1 text-sm text-[#817969]">
                    {listings.length} {description}
                </p>
            </div>
            {listings.length === 0 ? (
                <div className="rounded-xl border border-[#E6DCC8] bg-white p-6 text-sm text-[#817969]">
                    {empty}
                </div>
            ) : (
                <>
                    <div className="grid gap-4 md:grid-cols-2">
                        {visible.map((listing) => <ListingCard key={listing.id} listing={listing} />)}
                    </div>
                    <Pagination page={page} total={listings.length} onPageChange={onPageChange} />
                </>
            )}
        </section>
    );
}

export default function Search({
    query,
    results,
    meetingRequirements = [],
    otherRelevant = [],
    extraction,
    error,
    disclaimer,
}: Props) {
    const [term, setTerm] = useState(query ?? '');
    const [meetingPage, setMeetingPage] = useState(1);
    const [otherPage, setOtherPage] = useState(1);
    const [resultsPage, setResultsPage] = useState(1);
    const extracted = extraction?.status === 'ok';

    useEffect(() => {
        setMeetingPage(1);
        setOtherPage(1);
        setResultsPage(1);
    }, [query]);

    const submit = (event: FormEvent) => {
        event.preventDefault();

        router.get(
            route('materials.search'),
            { q: term || undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AuthenticatedLayout>
            <Head title="Search Materials" />

            <div className="mx-auto max-w-7xl space-y-7">
                <FlashMessages />

                <section>
                    <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                        Marketplace search
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                        Search Materials
                    </h1>
                    <p className="mt-2 max-w-3xl text-sm leading-6 text-[#817969]">
                        Describe the material you need, including quantity, price, or
                        location when they matter. Similarity still ranks the results.
                        Your own listings can appear here and are labeled separately
                        from other businesses.
                    </p>
                </section>

                <section className="rounded-xl border border-[#E6DCC8] bg-white p-5">
                    <form onSubmit={submit} className="flex flex-col gap-3 sm:flex-row">
                        <input
                            value={term}
                            onChange={(event) => setTerm(event.target.value)}
                            placeholder="Search for cotton fabric, HDPE regrind, leather offcuts..."
                            className="block w-full rounded-lg border border-[#D8D2C5] bg-white px-3 py-2.5 text-sm text-[#493F35] shadow-sm outline-none transition focus:border-[#355B3E] focus:ring-2 focus:ring-[#A3B18A]/40"
                        />
                        <button
                            type="submit"
                            className="inline-flex items-center justify-center rounded-lg bg-[#355B3E] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#29482F]"
                        >
                            Search
                        </button>
                    </form>
                    <p className="mt-3 text-sm leading-6 text-[#817969]">{disclaimer}</p>
                </section>

                {error && (
                    <div className="rounded-xl border border-[#E6DCC8] bg-[#F3E8E2] px-4 py-3 text-sm font-medium text-[#875C49]">
                        {error}
                    </div>
                )}

                {extraction?.message && !error && query !== '' && (
                    <div className="rounded-xl border border-[#E6DCC8] bg-[#F5EBD5] px-4 py-3 text-sm text-[#80652E]">
                        {extraction.message}
                    </div>
                )}

                {query !== '' && !error && extracted && (
                    <>
                        <ResultSection
                            title="Matches meeting requirements"
                            description="listings meet every stated requirement."
                            listings={meetingRequirements}
                            empty="No ranked listing meets every stated requirement."
                            page={meetingPage}
                            onPageChange={setMeetingPage}
                        />
                        <ResultSection
                            title="Other relevant materials"
                            description="listings are semantically relevant, with a mismatched or unknown requirement."
                            listings={otherRelevant}
                            empty="No other semantically relevant listings were found."
                            page={otherPage}
                            onPageChange={setOtherPage}
                        />
                    </>
                )}

                {query !== '' && !error && !extracted && (
                    <section className="space-y-4">
                        <p className="text-sm text-[#817969]">
                            {results.length} active listing{results.length === 1 ? '' : 's'} ranked for “{query}”.
                        </p>

                        {results.length === 0 ? (
                            <div className="rounded-xl border border-[#E6DCC8] bg-white p-6 text-sm text-[#817969]">
                                No active listings with stored embeddings matched this query.
                            </div>
                        ) : (
                            <>
                                <div className="grid gap-4 md:grid-cols-2">
                                    {pageItems(results, resultsPage).map((listing) => (
                                        <ListingCard key={listing.id} listing={listing} />
                                    ))}
                                </div>
                                <Pagination
                                    page={resultsPage}
                                    total={results.length}
                                    onPageChange={setResultsPage}
                                />
                            </>
                        )}
                    </section>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
