
import { Link, usePage } from '@inertiajs/react';
import { PropsWithChildren, ReactNode, useState } from 'react';

type NavItem = {
    label: string;
    href: string;
    routeName: string;
    icon: string;
};

const navigation: NavItem[] = [
    { label: 'Overview', href: '/dashboard', routeName: 'dashboard', icon: 'grid' },
    { label: 'Material Listings', href: '/materials', routeName: 'materials.index', icon: 'box' },
    { label: 'Search Materials', href: '/materials/search', routeName: 'materials.search', icon: 'search' },
    { label: 'Material Requirements', href: '/requirements', routeName: 'requirements.index', icon: 'search' },
    { label: 'Matches', href: '/matches', routeName: 'matches.index', icon: 'link' },
    { label: 'Business Profile', href: '/business-profile', routeName: 'business-profile.edit', icon: 'building' },
];

function Icon({ name, size = 20 }: { name: string; size?: number }) {
    const common = {
        width: size,
        height: size,
        viewBox: '0 0 24 24',
        fill: 'none',
        stroke: 'currentColor',
        strokeWidth: 1.7,
        strokeLinecap: 'round' as const,
        strokeLinejoin: 'round' as const,
        'aria-hidden': true as const,
    };

    const paths: Record<string, React.ReactNode> = {
        grid: <><rect x="3" y="3" width="7" height="7" rx="1.5" /><rect x="14" y="3" width="7" height="7" rx="1.5" /><rect x="3" y="14" width="7" height="7" rx="1.5" /><rect x="14" y="14" width="7" height="7" rx="1.5" /></>,
        box: <><path d="m12 3 9 5-9 5-9-5 9-5Z" /><path d="m3 8 9 5 9-5" /><path d="M3 8v9l9 5 9-5V8" /><path d="M12 13v9" /></>,
        search: <><circle cx="10.5" cy="10.5" r="6.5" /><path d="m16 16 4.5 4.5" /></>,
        link: <><path d="M10 13a5 5 0 0 0 7.1 0l3-3a5 5 0 0 0-7.1-7.1l-1.7 1.7" /><path d="M14 11a5 5 0 0 0-7.1 0l-3 3a5 5 0 0 0 7.1 7.1l1.7-1.7" /></>,
        building: <><rect x="4" y="3" width="16" height="18" rx="2" /><path d="M9 21v-4h6v4M8 7h2m4 0h2M8 11h2m4 0h2" /></>,
        leaf: <><path d="M20 4c-8 0-14 3-14 10a6 6 0 0 0 6 6c7 0 8-8 8-16Z" /><path d="M4 21c3-5 6-8 11-11" /></>,
        menu: <><path d="M4 6h16M4 12h16M4 18h16" /></>,
        close: <><path d="m6 6 12 12M18 6 6 18" /></>,
        logout: <><path d="M10 17l5-5-5-5M15 12H3" /><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" /></>,
        arrow: <><path d="M7 17 17 7M7 7h10v10" /></>,
    };

    return <svg {...common}>{paths[name] ?? paths.grid}</svg>;
}

export default function AuthenticatedLayout({
    children,
    header,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const { auth } = usePage().props as {
        auth: { user: { name: string; email: string } };
    };

    const user = auth.user;
    const [mobileOpen, setMobileOpen] = useState(false);
    const currentRoute = route().current();

    const initials = user.name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();

    const isActive = (item: NavItem) => {
        if (item.routeName === 'dashboard') {
            return currentRoute === 'dashboard';
        }

        if (item.routeName === 'materials.index') {
            return (
                typeof currentRoute === 'string' &&
                currentRoute.startsWith('materials.') &&
                currentRoute !== 'materials.search'
            );
        }

        if (item.routeName === 'materials.search') {
            return currentRoute === 'materials.search';
        }

        if (item.routeName === 'requirements.index') {
            return (
                typeof currentRoute === 'string' &&
                currentRoute.startsWith('requirements.')
            );
        }

        if (item.routeName === 'matches.index') {
            return (
                typeof currentRoute === 'string' &&
                currentRoute.startsWith('matches.')
            );
        }

        return currentRoute === item.routeName;
    };

    return (
        <div className="min-h-screen bg-[#FAF7F0] text-[#493F35]">
            {mobileOpen && (
                <button
                    type="button"
                    aria-label="Close navigation"
                    onClick={() => setMobileOpen(false)}
                    className="fixed inset-0 z-40 bg-[#211E19]/40 lg:hidden"
                />
            )}

            <aside
                className={`fixed inset-y-0 left-0 z-50 flex w-[260px] flex-col bg-[#355B3E] text-white transition-transform duration-200 lg:translate-x-0 ${
                    mobileOpen ? 'translate-x-0' : '-translate-x-full'
                }`}
            >
                <div className="flex h-[84px] items-center justify-between border-b border-white/10 px-6">
                    <Link
                        href="/dashboard"
                        className="flex items-center gap-3"
                        onClick={() => setMobileOpen(false)}
                    >
                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#A3B18A] text-[#253B29]">
                            <Icon name="leaf" size={23} />
                        </div>
                        <div>
                            <div className="text-xl font-bold tracking-tight">ReMat<span className="text-[#D9C8A5]"> AI</span></div>
                            <div className="mt-0.5 text-[10px] font-medium uppercase tracking-[0.19em] text-white/60">
                                Materials marketplace
                            </div>
                        </div>
                    </Link>

                    <button
                        type="button"
                        aria-label="Close navigation"
                        onClick={() => setMobileOpen(false)}
                        className="rounded-lg p-2 text-white/70 hover:bg-white/10 lg:hidden"
                    >
                        <Icon name="close" />
                    </button>
                </div>

                <div className="px-4 pb-2 pt-8">
                    <p className="px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/45">
                        Workspace
                    </p>
                </div>

                <nav className="flex-1 space-y-1 overflow-y-auto px-4 py-2">
                    {navigation.map((item) => {
                        const active = isActive(item);

                        return (
                            <Link
                                key={item.label}
                                href={item.href}
                                onClick={() => setMobileOpen(false)}
                                className={`group flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition ${
                                    active
                                        ? 'bg-[#FAF7F0] text-[#355B3E] shadow-sm'
                                        : 'text-white/75 hover:bg-white/10 hover:text-white'
                                }`}
                            >
                                <Icon name={item.icon} size={19} />
                                <span>{item.label}</span>
                                {active && (
                                    <span className="ml-auto h-1.5 w-1.5 rounded-full bg-[#78915D]" />
                                )}
                            </Link>
                        );
                    })}
                </nav>

                <div className="m-4 rounded-xl border border-white/10 bg-white/[0.06] p-4">
                    <div className="flex items-center gap-2 text-sm font-semibold">
                        <Icon name="leaf" size={17} />
                        Circular by design
                    </div>
                    <p className="mt-2 text-xs leading-5 text-white/60">
                        Turn surplus materials into new opportunities.
                    </p>
                </div>

                <div className="border-t border-white/10 p-4">
                    <Link
                        href={route('profile.edit')}
                        className="flex items-center gap-3 rounded-xl p-2 transition hover:bg-white/10"
                    >
                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#A3B18A] text-sm font-bold text-[#253B29]">
                            {initials}
                        </div>
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-sm font-semibold">{user.name}</p>
                            <p className="truncate text-xs text-white/55">{user.email}</p>
                        </div>
                        <Icon name="arrow" size={16} />
                    </Link>

                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="mt-2 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-white/65 transition hover:bg-white/10 hover:text-white"
                    >
                        <Icon name="logout" size={17} />
                        Sign out
                    </Link>
                </div>
            </aside>

            <div className="min-h-screen lg:pl-[260px]">
                <header className="sticky top-0 z-30 flex h-[72px] items-center justify-between border-b border-[#E6DCC8] bg-[#FAF7F0]/95 px-5 backdrop-blur sm:px-8">
                    <div className="flex items-center gap-3">
                        <button
                            type="button"
                            aria-label="Open navigation"
                            onClick={() => setMobileOpen(true)}
                            className="rounded-lg p-2 text-[#355B3E] hover:bg-[#E6DCC8]/60 lg:hidden"
                        >
                            <Icon name="menu" size={22} />
                        </button>
                        <div>
                            <p className="text-xs text-[#817969]">Welcome back,</p>
                            <p className="text-sm font-semibold text-[#493F35]">{user.name}</p>
                        </div>
                    </div>

                    <div className="hidden items-center gap-2 rounded-full border border-[#E6DCC8] bg-white px-3 py-2 text-xs font-medium text-[#65744F] sm:flex">
                        <span className="h-2 w-2 rounded-full bg-[#78915D]" />
                        Reuse. Remake. ReMat.
                    </div>
                </header>

                <main className="mx-auto w-full max-w-[1600px] p-5 sm:p-8 lg:p-10">
                    {header && (
                        <div className="mb-6">
                            {header}
                        </div>
                    )}
                    {children}
                </main>
            </div>
        </div>
    );
}
