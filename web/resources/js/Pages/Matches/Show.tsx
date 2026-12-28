import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import FlashMessages from '../Materials/FlashMessages';

type MatchShow = {
    id: number;
    status: 'suggested' | 'accepted' | 'rejected' | 'expired';
    actionable: boolean;
    semantic_similarity: string | number | null;
    compatibility_score: string | number | null;
    location_score: string | number | null;
    price_score: string | number | null;
    final_score: string | number;
    generated_at: string | null;
    role: 'listing_owner' | 'requirement_owner';
    listing: {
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
        exchange_allowed: boolean;
        status: string;
        category: string | null;
        business_name: string | null;
    };
    requirement: {
        title: string;
        material_name: string | null;
        description: string;
        quantity: string | number;
        unit: string;
        max_price_per_unit: string | number | null;
        currency: string;
        city: string;
        country_code: string | null;
        exchange_accepted: boolean;
        status: string;
        category: string | null;
        business_name: string | null;
    };
    explanation: {
        summary?: string;
        method?: string;
        retrieved_facts?: Record<string, unknown>;
        verified_facts?: Record<string, unknown>;
        reasons?: string[];
        semantic_similarity?: { note?: string; model?: string; value?: number };
        generator?: { note?: string; model?: string };
        limitations?: string[];
        scores?: Record<string, unknown>;
    } | null;
    feedback: { feedback: string; comment: string | null } | null;
};

type Props = {
    match: MatchShow;
};

const statusStyles: Record<MatchShow['status'], string> = {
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

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <p className="text-xs font-semibold uppercase tracking-wider text-[#817969]">{label}</p>
            <p className="mt-1 text-sm text-[#493F35]">{value}</p>
        </div>
    );
}

export default function Show({ match }: Props) {
    const [acting, setActing] = useState(false);
    const form = useForm({
        feedback: match.feedback?.feedback ?? 'relevant',
        comment: match.feedback?.comment ?? '',
    });

    const decide = (action: 'accept' | 'reject') => {
        setActing(true);
        router.patch(route(`matches.${action}`, match.id), {}, { onFinish: () => setActing(false) });
    };

    const submitFeedback = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('matches.feedback', match.id));
    };

    const canDecide = match.actionable && (match.status === 'suggested' || match.status === 'accepted' || match.status === 'rejected');

    return (
        <AuthenticatedLayout>
            <Head title="Match details" />

            <div className="mx-auto max-w-5xl space-y-6">
                <FlashMessages />

                <section className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                            Material match
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                            {match.listing.title}
                        </h1>
                        <p className="mt-2 text-sm text-[#817969]">
                            Compared with {match.requirement.title}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {canDecide && match.status !== 'accepted' && (
                            <button
                                type="button"
                                disabled={acting}
                                onClick={() => decide('accept')}
                                className="rounded-lg bg-[#355B3E] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#29482F] disabled:opacity-60"
                            >
                                Accept
                            </button>
                        )}
                        {canDecide && match.status !== 'rejected' && (
                            <button
                                type="button"
                                disabled={acting}
                                onClick={() => decide('reject')}
                                className="rounded-lg border border-[#E6DCC8] bg-white px-4 py-2.5 text-sm font-semibold text-[#875C49] hover:bg-[#FAF7F0] disabled:opacity-60"
                            >
                                Reject
                            </button>
                        )}
                    </div>
                </section>

                <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
                    <div className="mb-6 flex flex-wrap items-center gap-3">
                        <span className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize ${statusStyles[match.status]}`}>
                            {match.status}
                        </span>
                        <span className="text-sm text-[#817969]">
                            Ranking score {formatScore(match.final_score)}. This is not a guarantee of a successful exchange.
                        </span>
                    </div>

                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        <Detail label="Retrieval similarity" value={formatScore(match.semantic_similarity)} />
                        <Detail label="Generator score" value={formatScore(match.compatibility_score)} />
                        <Detail label="Final score" value={formatScore(match.final_score)} />
                        <Detail label="Method" value={match.explanation?.method === 'semantic-retrieval' ? 'Semantic retrieval' : 'Stored match'} />
                    </div>
                </section>

                <section className="grid gap-4 lg:grid-cols-2">
                    <div className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm">
                        <h2 className="text-lg font-semibold text-[#493F35]">Listing</h2>
                        <p className="mt-1 text-sm text-[#817969]">{match.listing.business_name}</p>
                        <p className="mt-4 text-sm leading-6 text-[#493F35]">{match.listing.description}</p>
                        <div className="mt-5 grid gap-4 sm:grid-cols-2">
                            <Detail label="Material" value={match.listing.material_name} />
                            <Detail label="Category" value={match.listing.category ?? 'Not specified'} />
                            <Detail label="Quantity" value={`${match.listing.quantity} ${match.listing.unit}`} />
                            <Detail
                                label="Price"
                                value={
                                    match.listing.price_per_unit !== null
                                        ? `${match.listing.currency} ${match.listing.price_per_unit}`
                                        : 'Not specified'
                                }
                            />
                            <Detail label="Location" value={`${match.listing.city}${match.listing.country_code ? `, ${match.listing.country_code}` : ''}`} />
                            <Detail label="Exchange" value={match.listing.exchange_allowed ? 'Allowed' : 'Not allowed'} />
                        </div>
                    </div>

                    <div className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm">
                        <h2 className="text-lg font-semibold text-[#493F35]">Requirement</h2>
                        <p className="mt-1 text-sm text-[#817969]">{match.requirement.business_name}</p>
                        <p className="mt-4 text-sm leading-6 text-[#493F35]">{match.requirement.description}</p>
                        <div className="mt-5 grid gap-4 sm:grid-cols-2">
                            <Detail label="Material" value={match.requirement.material_name ?? 'Not specified'} />
                            <Detail label="Category" value={match.requirement.category ?? 'Not specified'} />
                            <Detail label="Quantity" value={`${match.requirement.quantity} ${match.requirement.unit}`} />
                            <Detail
                                label="Maximum price"
                                value={
                                    match.requirement.max_price_per_unit !== null
                                        ? `${match.requirement.currency} ${match.requirement.max_price_per_unit}`
                                        : 'Not specified'
                                }
                            />
                            <Detail label="Location" value={`${match.requirement.city}${match.requirement.country_code ? `, ${match.requirement.country_code}` : ''}`} />
                            <Detail label="Exchange" value={match.requirement.exchange_accepted ? 'Accepted' : 'Not accepted'} />
                        </div>
                    </div>
                </section>

                <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
                    <h2 className="text-lg font-semibold text-[#493F35]">Why this pair was ranked</h2>
                    <p className="mt-3 text-sm leading-6 text-[#493F35]">
                        {match.explanation?.summary ?? 'No explanation is stored for this match.'}
                    </p>
                    {match.explanation?.semantic_similarity?.note && (
                        <p className="mt-3 text-sm leading-6 text-[#817969]">
                            {match.explanation.semantic_similarity.note}
                            {match.explanation.semantic_similarity.model
                                ? ` Model: ${match.explanation.semantic_similarity.model}.`
                                : ''}
                        </p>
                    )}
                    {match.explanation?.generator?.note && (
                        <p className="mt-3 text-sm leading-6 text-[#817969]">
                            {match.explanation.generator.note}
                            {match.explanation.generator.model
                                ? ` Generator: ${match.explanation.generator.model}.`
                                : ''}
                        </p>
                    )}
                    {match.explanation?.reasons && match.explanation.reasons.length > 0 && (
                        <ul className="mt-4 list-disc space-y-1 pl-5 text-sm text-[#493F35]">
                            {match.explanation.reasons.map((reason) => (
                                <li key={reason}>{reason}</li>
                            ))}
                        </ul>
                    )}
                    {match.explanation?.limitations && match.explanation.limitations.length > 0 && (
                        <ul className="mt-4 list-disc space-y-1 pl-5 text-sm text-[#817969]">
                            {match.explanation.limitations.map((limitation) => (
                                <li key={limitation}>{limitation}</li>
                            ))}
                        </ul>
                    )}
                    {(match.explanation?.retrieved_facts || match.explanation?.verified_facts) && (
                        <pre className="mt-4 overflow-x-auto rounded-xl bg-[#FAF7F0] p-4 text-xs leading-6 text-[#493F35]">
                            {JSON.stringify(match.explanation.retrieved_facts ?? match.explanation.verified_facts, null, 2)}
                        </pre>
                    )}
                    <p className="mt-4 text-xs text-[#817969]">
                        Generated {match.generated_at ? match.generated_at.slice(0, 19).replace('T', ' ') : 'at an unknown time'}.
                    </p>
                </section>

                <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
                    <h2 className="text-lg font-semibold text-[#493F35]">Feedback</h2>
                    <p className="mt-2 text-sm leading-6 text-[#817969]">
                        Feedback records your assessment. It does not mark a completed transaction and does not retrain the model.
                    </p>
                    <form onSubmit={submitFeedback} className="mt-4 space-y-4">
                        <div>
                            <label htmlFor="feedback" className="text-sm font-medium text-[#493F35]">
                                Assessment
                            </label>
                            <select
                                id="feedback"
                                value={form.data.feedback}
                                onChange={(event) => form.setData('feedback', event.target.value)}
                                className="mt-1 w-full rounded-lg border-[#E6DCC8] text-sm text-[#493F35] shadow-sm focus:border-[#A3B18A] focus:ring-[#A3B18A]"
                            >
                                <option value="relevant">Relevant</option>
                                <option value="irrelevant">Irrelevant</option>
                                <option value="contacted">Contacted</option>
                            </select>
                        </div>
                        <div>
                            <label htmlFor="comment" className="text-sm font-medium text-[#493F35]">
                                Comment
                            </label>
                            <textarea
                                id="comment"
                                value={form.data.comment}
                                onChange={(event) => form.setData('comment', event.target.value)}
                                className="mt-1 w-full rounded-lg border-[#E6DCC8] text-sm text-[#493F35] shadow-sm focus:border-[#A3B18A] focus:ring-[#A3B18A]"
                                rows={3}
                            />
                        </div>
                        {form.errors.feedback && (
                            <p className="text-sm text-red-600">{form.errors.feedback}</p>
                        )}
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="rounded-lg bg-[#355B3E] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#29482F] disabled:opacity-60"
                        >
                            {form.processing ? 'Saving...' : 'Save feedback'}
                        </button>
                    </form>
                </section>

                <Link href={route('matches.index')} className="inline-flex text-sm font-semibold text-[#355B3E] hover:text-[#78915D]">
                    Back to matches
                </Link>
            </div>
        </AuthenticatedLayout>
    );
}
