import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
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
    material_category: { id: number; name: string } | null;
    business_profile: { business_name: string; city: string | null } | null;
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

function formatDate(value: string | null): string {
    return value ? value.slice(0, 10) : 'Not specified';
}

function ListingCard({ listing }: { listing: SearchResult }) {
    return (
        <article className="rounded-xl border border-[#E6DCC8] bg-white p-5">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h3 className="text-lg font-semibold text-[#355B3E]">{listing.title}</h3>
                    <p className="mt-1 text-sm text-[#817969]">
                        {listing.material_name}
                        {listing.material_category ? ` · ${listing.material_category.name}` : ''}
                        {listing.business_profile ? ` · ${listing.business_profile.business_name}` : ''}
                    </p>
                </div>
                <p className="text-sm font-medium text-[#355B3E]">
                    Similarity {listing.similarity.toFixed(2)}
                </p>
            </div>
            <p className="mt-3 text-sm leading-6 text-[#493F35]">{listing.description}</p>
            <dl className="mt-4 grid gap-3 text-sm text-[#493F35] sm:grid-cols-2 lg:grid-cols-4">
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
                <div>
                    <dt className="text-[#817969]">Availability</dt>
                    <dd>
                        {formatDate(listing.available_from)} to {formatDate(listing.available_until)}
                    </dd>
                </div>
            </dl>
        </article>
    );
}

function ResultSection({
    title,
    description,
    listings,
    empty,
}: {
    title: string;
    description: string;
    listings: SearchResult[];
    empty: string;
}) {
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
                listings.map((listing) => <ListingCard key={listing.id} listing={listing} />)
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
    const extracted = extraction?.status === 'ok';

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
                        />
                        <ResultSection
                            title="Other relevant materials"
                            description="listings are semantically relevant, with a mismatched or unknown requirement."
                            listings={otherRelevant}
                            empty="No other semantically relevant listings were found."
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
                            results.map((listing) => <ListingCard key={listing.id} listing={listing} />)
                        )}
                    </section>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
