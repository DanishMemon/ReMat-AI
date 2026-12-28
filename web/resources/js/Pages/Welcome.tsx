
import { Head, Link } from '@inertiajs/react';

type WelcomeProps = {
    canLogin: boolean;
    canRegister: boolean;
};

function LeafIcon({ className = 'h-6 w-6' }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.7"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M20 4c-8 0-14 3-14 10a6 6 0 0 0 6 6c7 0 10-8 8-16Z" />
            <path d="M4 21c3-6 7-9 12-12" />
        </svg>
    );
}

function ArrowIcon() {
    return (
        <svg
            className="ml-2 h-4 w-4"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M5 12h14" />
            <path d="m12 5 7 7-7 7" />
        </svg>
    );
}

function FactoryIcon({ className = 'h-6 w-6' }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.7"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M3 21h18M5 21V9l6 4V9l6 4V5h3v16" />
            <path d="M8 17h1M13 17h1M17 9h1" />
        </svg>
    );
}

function BoxIcon({ className = 'h-6 w-6' }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.7"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="m12 3 9 5-9 5-9-5 9-5Z" />
            <path d="m3 8 9 5 9-5M3 13l9 5 9-5M3 8v8l9 5 9-5V8" />
        </svg>
    );
}

export default function Welcome({
    canLogin,
    canRegister,
}: WelcomeProps) {
    return (
        <>
            <Head title="ReMat AI — Give Materials a Second Life" />

            <div className="min-h-screen overflow-hidden bg-[#FAF7F0] text-[#493F35]">
                {/* Navigation */}
                <header className="relative z-10 border-b border-[#E6DCC8]/70 bg-[#FAF7F0]/95">
                    <div className="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8">
                        <Link href="/" className="flex items-center gap-3">
                            <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-[#355B3E] text-white">
                                <LeafIcon className="h-6 w-6" />
                            </span>

                            <span>
                                <span className="block text-xl font-bold tracking-tight">
                                    ReMat<span className="text-[#71875B]"> AI</span>
                                </span>
                                <span className="block text-[10px] font-semibold uppercase tracking-[0.2em] text-[#82796C]">
                                    Materials, reimagined
                                </span>
                            </span>
                        </Link>

                        <nav className="flex items-center gap-3 sm:gap-6">
                            <a
                                href="#how-it-works"
                                className="hidden text-sm font-medium text-[#665D51] transition hover:text-[#355B3E] sm:inline"
                            >
                                How it works
                            </a>

                            {canLogin && (
                                <Link
                                    href={route('login')}
                                    className="text-sm font-semibold text-[#355B3E] hover:text-[#294831]"
                                >
                                    Log in
                                </Link>
                            )}

                            {canRegister && (
                                <Link
                                    href={route('register')}
                                    className="rounded-lg bg-[#355B3E] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#294831] sm:px-5"
                                >
                                    Get started
                                </Link>
                            )}
                        </nav>
                    </div>
                </header>

                <main>
                    {/* Hero */}
                    <section className="relative">
                        <div className="mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-2 lg:gap-16 lg:py-28">
                            <div>
                                <div className="mb-7 inline-flex items-center gap-2 rounded-full border border-[#A3B18A]/60 bg-[#A3B18A]/20 px-4 py-2 text-sm font-medium text-[#355B3E]">
                                    <LeafIcon className="h-4 w-4" />
                                    A smarter way to reuse materials
                                </div>

                                <h1 className="max-w-xl text-4xl font-bold leading-[1.12] tracking-tight text-[#493F35] sm:text-5xl lg:text-6xl">
                                    Waste less.
                                    <br />
                                    <span className="text-[#355B3E]">
                                        Find more value.
                                    </span>
                                </h1>

                                <p className="mt-6 max-w-xl text-base leading-8 text-[#756B5E] sm:text-lg">
                                    Connect businesses that have surplus materials
                                    with those that need them. ReMat AI helps uncover
                                    useful material opportunities beyond different
                                    names, descriptions, and locations.
                                </p>

                                <div className="mt-9 flex flex-wrap items-center gap-4">
                                    {canRegister && (
                                        <Link
                                            href={route('register')}
                                            className="inline-flex items-center rounded-lg bg-[#355B3E] px-6 py-3.5 text-sm font-semibold text-white shadow-md shadow-[#355B3E]/15 transition hover:-translate-y-0.5 hover:bg-[#294831]"
                                        >
                                            Start exploring
                                            <ArrowIcon />
                                        </Link>
                                    )}

                                    <a
                                        href="#how-it-works"
                                        className="rounded-lg border border-[#D8CBB5] bg-white/70 px-6 py-3.5 text-sm font-semibold text-[#493F35] transition hover:border-[#A3B18A] hover:bg-white"
                                    >
                                        See how it works
                                    </a>
                                </div>

                                <div className="mt-10 flex items-center gap-3 text-sm text-[#756B5E]">
                                    <span className="flex -space-x-2">
                                        <span className="flex h-9 w-9 items-center justify-center rounded-full border-2 border-[#FAF7F0] bg-[#D8E0CA] text-[#355B3E]">
                                            <LeafIcon className="h-4 w-4" />
                                        </span>
                                        <span className="flex h-9 w-9 items-center justify-center rounded-full border-2 border-[#FAF7F0] bg-[#E6DCC8] text-[#493F35]">
                                            <FactoryIcon className="h-4 w-4" />
                                        </span>
                                    </span>
                                    Built for businesses and material reuse
                                </div>
                            </div>

                            {/* Illustrative material matching panel */}
                            <div className="relative mx-auto w-full max-w-lg">
                                <div className="absolute -right-5 -top-5 h-32 w-32 rounded-full bg-[#A3B18A]/30 blur-2xl" />
                                <div className="absolute -bottom-6 -left-5 h-36 w-36 rounded-full bg-[#E6DCC8]/70 blur-2xl" />

                                <div className="relative rounded-3xl border border-[#E6DCC8] bg-white p-5 shadow-xl shadow-[#493F35]/5 sm:p-7">
                                    <div className="flex items-center justify-between border-b border-[#EEE7DA] pb-5">
                                        <div>
                                            <p className="text-xs font-semibold uppercase tracking-[0.16em] text-[#8A806F]">
                                                Material opportunities
                                            </p>
                                            <h2 className="mt-1 text-xl font-bold text-[#493F35]">
                                                A better fit, found
                                            </h2>
                                        </div>

                                        <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-[#E7EDDE] text-[#355B3E]">
                                            <LeafIcon />
                                        </span>
                                    </div>

                                    <div className="mt-6 rounded-2xl border border-[#E6DCC8] bg-[#FAF7F0] p-4">
                                        <div className="flex items-start gap-3">
                                            <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#E6DCC8] text-[#493F35]">
                                                <BoxIcon className="h-6 w-6" />
                                            </div>

                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-bold">
                                                    Surplus cardboard
                                                </p>
                                                <p className="mt-1 text-xs text-[#82796C]">
                                                    Packaging supplier · Available material
                                                </p>
                                                <span className="mt-3 inline-flex rounded-full bg-[#E7EDDE] px-2.5 py-1 text-xs font-semibold text-[#355B3E]">
                                                    Material listing
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div className="flex justify-center py-3">
                                        <span className="flex h-8 w-8 items-center justify-center rounded-full border border-[#A3B18A] bg-white text-[#355B3E]">
                                            <svg
                                                viewBox="0 0 24 24"
                                                className="h-4 w-4"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                                aria-hidden="true"
                                            >
                                                <path d="M12 5v14M5 12l7 7 7-7" />
                                            </svg>
                                        </span>
                                    </div>

                                    <div className="rounded-2xl border border-[#A3B18A]/70 bg-[#F1F4EA] p-4">
                                        <div className="flex items-start gap-3">
                                            <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white text-[#355B3E]">
                                                <FactoryIcon className="h-6 w-6" />
                                            </div>

                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-bold">
                                                    Packaging manufacturer
                                                </p>
                                                <p className="mt-1 text-xs text-[#756B5E]">
                                                    Looking for reusable cardboard
                                                </p>
                                                <span className="mt-3 inline-flex rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-[#355B3E]">
                                                    Potential match
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <p className="mt-5 text-center text-xs leading-5 text-[#82796C]">
                                        Illustrative example · Actual matches depend on
                                        material compatibility and listing data.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    {/* How it works */}
                    <section
                        id="how-it-works"
                        className="border-y border-[#E6DCC8] bg-white/65"
                    >
                        <div className="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
                            <div className="mx-auto max-w-2xl text-center">
                                <p className="text-xs font-bold uppercase tracking-[0.2em] text-[#71875B]">
                                    How it works
                                </p>

                                <h2 className="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">
                                    Turn surplus into opportunity
                                </h2>

                                <p className="mt-4 leading-7 text-[#756B5E]">
                                    A straightforward way to make useful materials
                                    easier to discover and put to work.
                                </p>
                            </div>

                            <div className="mt-12 grid gap-5 md:grid-cols-3">
                                {[
                                    {
                                        number: '01',
                                        title: 'List your materials',
                                        description:
                                            'Describe surplus materials your business can offer, including quantity, condition, and location.',
                                    },
                                    {
                                        number: '02',
                                        title: 'Discover opportunities',
                                        description:
                                            'Explore relevant listings and requirements using material meaning and practical compatibility.',
                                    },
                                    {
                                        number: '03',
                                        title: 'Connect and reuse',
                                        description:
                                            'Review potential matches and contact the other business to discuss the details.',
                                    },
                                ].map((step) => (
                                    <article
                                        key={step.number}
                                        className="rounded-2xl border border-[#E6DCC8] bg-[#FAF7F0] p-6 sm:p-7"
                                    >
                                        <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-[#355B3E] text-sm font-bold text-white">
                                            {step.number}
                                        </span>

                                        <h3 className="mt-5 text-lg font-bold">
                                            {step.title}
                                        </h3>

                                        <p className="mt-3 text-sm leading-7 text-[#756B5E]">
                                            {step.description}
                                        </p>
                                    </article>
                                ))}
                            </div>
                        </div>
                    </section>

                    {/* Benefits */}
                    <section className="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
                        <div className="grid items-center gap-10 lg:grid-cols-2 lg:gap-20">
                            <div>
                                <p className="text-xs font-bold uppercase tracking-[0.2em] text-[#71875B]">
                                    Why ReMat AI
                                </p>

                                <h2 className="mt-3 max-w-xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl">
                                    Materials deserve more than one use.
                                </h2>

                                <p className="mt-5 max-w-xl leading-8 text-[#756B5E]">
                                    One business's excess can be another business's
                                    useful input. ReMat AI is designed to help
                                    businesses find those opportunities with less
                                    manual searching.
                                </p>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="rounded-2xl border border-[#E6DCC8] bg-white p-5">
                                    <LeafIcon className="h-7 w-7 text-[#355B3E]" />
                                    <h3 className="mt-4 font-bold">
                                        Smarter discovery
                                    </h3>
                                    <p className="mt-2 text-sm leading-6 text-[#756B5E]">
                                        Find potentially relevant materials even when
                                        descriptions use different words.
                                    </p>
                                </div>

                                <div className="rounded-2xl border border-[#E6DCC8] bg-white p-5">
                                    <svg
                                        viewBox="0 0 24 24"
                                        className="h-7 w-7 text-[#355B3E]"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.7"
                                        aria-hidden="true"
                                    >
                                        <circle cx="12" cy="12" r="9" />
                                        <path d="M12 7v5l3 2" />
                                    </svg>
                                    <h3 className="mt-4 font-bold">
                                        Less manual searching
                                    </h3>
                                    <p className="mt-2 text-sm leading-6 text-[#756B5E]">
                                        Bring relevant material opportunities into
                                        one place.
                                    </p>
                                </div>

                                <div className="rounded-2xl border border-[#E6DCC8] bg-white p-5">
                                    <svg
                                        viewBox="0 0 24 24"
                                        className="h-7 w-7 text-[#355B3E]"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.7"
                                        aria-hidden="true"
                                    >
                                        <path d="M12 3v18M3 12h18M5.6 5.6l12.8 12.8M18.4 5.6 5.6 18.4" />
                                    </svg>
                                    <h3 className="mt-4 font-bold">
                                        Compatibility first
                                    </h3>
                                    <p className="mt-2 text-sm leading-6 text-[#756B5E]">
                                        Consider material properties and other
                                        constraints, not just similar wording.
                                    </p>
                                </div>

                                <div className="rounded-2xl border border-[#E6DCC8] bg-white p-5">
                                    <svg
                                        viewBox="0 0 24 24"
                                        className="h-7 w-7 text-[#355B3E]"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.7"
                                        aria-hidden="true"
                                    >
                                        <path d="M12 3 4 7v5c0 5 3.5 8 8 9 4.5-1 8-4 8-9V7l-8-4Z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                    <h3 className="mt-4 font-bold">
                                        Business control
                                    </h3>
                                    <p className="mt-2 text-sm leading-6 text-[#756B5E]">
                                        Review potential matches and decide which
                                        opportunities to pursue.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    {/* Call to action */}
                    <section className="px-5 pb-16 sm:px-8 sm:pb-20">
                        <div className="mx-auto max-w-7xl overflow-hidden rounded-3xl bg-[#355B3E] px-6 py-12 text-center text-white sm:px-12 sm:py-16">
                            <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10">
                                <LeafIcon className="h-7 w-7" />
                            </div>

                            <h2 className="mx-auto mt-5 max-w-2xl text-3xl font-bold tracking-tight sm:text-4xl">
                                Give your materials a new opportunity.
                            </h2>

                            <p className="mx-auto mt-4 max-w-xl leading-7 text-white/75">
                                Create your business account and start exploring a
                                more connected approach to material reuse.
                            </p>

                            {canRegister && (
                                <Link
                                    href={route('register')}
                                    className="mt-8 inline-flex items-center rounded-lg bg-[#FAF7F0] px-6 py-3.5 text-sm font-bold text-[#355B3E] transition hover:bg-white"
                                >
                                    Get started
                                    <ArrowIcon />
                                </Link>
                            )}
                        </div>
                    </section>
                </main>

                {/* Footer */}
                <footer className="border-t border-[#E6DCC8]">
                    <div className="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-6 text-sm text-[#82796C] sm:flex-row sm:items-center sm:justify-between sm:px-8">
                        <Link href="/" className="font-bold text-[#355B3E]">
                            ReMat AI
                        </Link>

                        <p>
                            Helping businesses discover value in surplus materials.
                        </p>

                        <p>© {new Date().getFullYear()} ReMat AI</p>
                    </div>
                </footer>
            </div>
        </>
    );
}
