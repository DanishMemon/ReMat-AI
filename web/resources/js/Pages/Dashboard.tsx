
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

const getStats = (
    activeListings: number,
    totalListings: number,
    activeRequirements: number,
    totalRequirements: number,
    suggestedMatches: number,
    totalMatches: number,
) => [
    {
        label: 'Active listings',
        value: String(activeListings),
        note:
            totalListings === 1
                ? '1 total listing'
                : `${totalListings} total listings`,
        icon: 'box',
    },
    {
        label: 'Open requirements',
        value: String(activeRequirements),
        note:
            totalRequirements === 1
                ? '1 total requirement'
                : `${totalRequirements} total requirements`,
        icon: 'search',
    },
    {
        label: 'Potential matches',
        value: String(suggestedMatches),
        note:
            totalMatches === 1
                ? '1 total match'
                : `${totalMatches} total matches`,
        icon: 'link',
    },
];

const getActions = (hasBusinessProfile: boolean) => [
    ...(!hasBusinessProfile
        ? [
              {
                  number: '01',
                  title: 'Set up your business',
                  description:
                      'Tell other businesses who you are and where you operate.',
                  href: '/business-profile',
                  action: 'Create business profile',
              },
          ]
        : []),
    {
        number: hasBusinessProfile ? '01' : '02',
        title: 'List surplus materials',
        description:
            'Make unused or excess materials available to other businesses.',
        href: '/materials',
        action: 'Explore material listings',
    },
    {
        number: hasBusinessProfile ? '02' : '03',
        title: 'Share what you need',
        description:
            'Describe the materials your business is looking for.',
        href: '/requirements',
        action: 'Add a requirement',
    },
];
type DashboardProps = {
    hasBusinessProfile: boolean;
    listingCounts: {
        active: number;
        total: number;
    };
    requirementCounts: {
        active: number;
        total: number;
    };
    matchCounts: {
        suggested: number;
        total: number;
    };
};

export default function Dashboard({
    hasBusinessProfile,
    listingCounts,
    requirementCounts,
    matchCounts,
}: DashboardProps) {
    const actions = getActions(hasBusinessProfile);
    const stats = getStats(
        listingCounts.active,
        listingCounts.total,
        requirementCounts.active,
        requirementCounts.total,
        matchCounts.suggested,
        matchCounts.total,
    );
    return (
        <AuthenticatedLayout>
            <Head title="Overview" />

            <div className="mx-auto max-w-7xl space-y-8">
                <section className="relative overflow-hidden rounded-2xl bg-[#355B3E] p-7 text-white sm:p-10">
                    <div className="relative z-10 max-w-2xl">
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#D5E0C7]">
                            ReMat AI workspace
                        </p>
                        <h1 className="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">
                            Make more from what you have.
                        </h1>
                        <p className="mt-4 max-w-xl text-sm leading-6 text-white/75 sm:text-base">
                            Discover opportunities to reuse surplus materials,
                            connect with businesses, and give resources a second life.
                        </p>
                        <Link
                            href={hasBusinessProfile ? '/materials' : '/business-profile'}
                            className="mt-7 inline-flex items-center rounded-lg bg-[#FAF7F0] px-5 py-3 text-sm font-semibold text-[#355B3E] transition hover:bg-[#E6DCC8]"
                        >
                            {hasBusinessProfile ? 'View material listings' : 'Set up your business'}
                            <span className="ml-2" aria-hidden="true">→</span>
                        </Link>
                    </div>

                    <div className="pointer-events-none absolute -right-10 -top-16 h-64 w-64 rounded-full border border-white/10" />
                    <div className="pointer-events-none absolute -right-2 -top-8 h-48 w-48 rounded-full border border-white/10" />
                    <div className="pointer-events-none absolute -bottom-24 right-28 h-48 w-48 rounded-full bg-[#A3B18A]/15 blur-2xl" />
                </section>

                <section>
                    <div className="mb-4">
                        <h2 className="text-lg font-semibold text-[#493F35]">Your workspace</h2>
                        <p className="mt-1 text-sm text-[#817969]">
                            Your material activity will appear here as you get started.
                        </p>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {stats.map((stat) => (
                            <div
                                key={stat.label}
                                className="rounded-xl border border-[#E6DCC8] bg-white p-5"
                            >
                                <p className="text-sm font-medium text-[#817969]">{stat.label}</p>
                                <p className="mt-4 text-3xl font-semibold text-[#355B3E]">{stat.value}</p>
                                <p className="mt-2 text-xs text-[#817969]">{stat.note}</p>
                            </div>
                        ))}
                    </div>
                </section>

                <section>
                    <div className="mb-4">
                        <h2 className="text-lg font-semibold text-[#493F35]">Get started</h2>
                        <p className="mt-1 text-sm text-[#817969]">
                            Complete these steps to start using ReMat AI.
                        </p>
                    </div>

                    <div className="grid gap-4 xl:grid-cols-3">
                        {actions.map((item) => (
                            <div
                                key={item.number}
                                className="flex flex-col rounded-xl border border-[#E6DCC8] bg-white p-6"
                            >
                                <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-[#E9EFE3] text-xs font-bold text-[#355B3E]">
                                    {item.number}
                                </span>
                                <h3 className="mt-5 text-base font-semibold text-[#493F35]">
                                    {item.title}
                                </h3>
                                <p className="mt-2 flex-1 text-sm leading-6 text-[#817969]">
                                    {item.description}
                                </p>
                                <Link
                                    href={item.href}
                                    className="mt-5 text-sm font-semibold text-[#355B3E] hover:text-[#78915D]"
                                >
                                    {item.action} <span aria-hidden="true">→</span>
                                </Link>
                            </div>
                        ))}
                    </div>
                </section>

                <footer className="border-t border-[#E6DCC8] pt-5 text-center text-xs text-[#817969]">
                    ReMat AI · Turning surplus into opportunity.
                </footer>
            </div>
        </AuthenticatedLayout>
    );
}
