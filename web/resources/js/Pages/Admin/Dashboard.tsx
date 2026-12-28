
import { Head } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';

type AdminStats = {
    users: number;
    businesses: number;
    categories: number;
    activeListings: number;
    activeRequirements: number;
    matches: number;
};

type AdminDashboardProps = {
    stats: AdminStats;
};

export default function AdminDashboard({ stats }: AdminDashboardProps) {
    const statCards = [
        {
            label: 'Registered Users',
            value: stats.users,
            description: 'Platform accounts',
        },
        {
            label: 'Businesses',
            value: stats.businesses,
            description: 'Registered businesses',
        },
        {
            label: 'Material Categories',
            value: stats.categories,
            description: 'Available categories',
        },
        {
            label: 'Active Listings',
            value: stats.activeListings,
            description: 'Materials available',
        },
        {
            label: 'Active Requirements',
            value: stats.activeRequirements,
            description: 'Materials needed',
        },
        {
            label: 'Material Matches',
            value: stats.matches,
            description: 'Generated matches',
        },
    ];

    return (
        <AdminLayout
            header={
                <div>
                    <p className="text-sm text-[#7B806B]">Administration</p>
                    <h2 className="mt-1 text-xl font-semibold text-[#355B3E]">
                        Admin Dashboard
                    </h2>
                </div>
            }
        >
            <Head title="Admin Dashboard" />

            <div className="mx-auto max-w-7xl space-y-8">
                <div>
                    <p className="text-sm font-medium text-[#7B806B]">
                        REMAT AI / ADMINISTRATION
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold text-[#355B3E]">
                        Platform overview
                    </h1>
                    <p className="mt-2 text-sm leading-6 text-[#6B6257]">
                        Monitor businesses, materials, requirements, and
                        activity across ReMat AI.
                    </p>
                </div>

                <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    {statCards.map((stat) => (
                        <div
                            key={stat.label}
                            className="rounded-2xl border border-[#E6DCC8] bg-white p-6 shadow-sm"
                        >
                            <p className="text-sm font-medium text-[#6B6257]">
                                {stat.label}
                            </p>
                            <p className="mt-4 text-3xl font-semibold text-[#355B3E]">
                                {stat.value.toLocaleString()}
                            </p>
                            <p className="mt-2 text-xs text-[#7A7166]">
                                {stat.description}
                            </p>
                        </div>
                    ))}
                </div>

                <section className="rounded-2xl border border-[#E6DCC8] bg-white p-6 shadow-sm">
                    <h2 className="text-lg font-semibold text-[#355B3E]">
                        Administration tools
                    </h2>
                    <p className="mt-2 text-sm leading-6 text-[#6B6257]">
                        Manage users, businesses, material categories,
                        listings, requirements, and matching activity as
                        each administration module is implemented.
                    </p>

                    <div className="mt-5 rounded-xl bg-[#FAF7F0] p-4">
                        <p className="text-sm font-medium text-[#493F35]">
                            Dashboard connected
                        </p>
                        <p className="mt-1 text-sm text-[#6B6257]">
                            Statistics are retrieved from the existing
                            database and refresh whenever the dashboard loads.
                        </p>
                    </div>
                </section>
            </div>
        </AdminLayout>
    );
}
