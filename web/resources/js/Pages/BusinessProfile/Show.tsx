import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

type Profile = {
    id: number;
    business_name: string;
    business_type: string | null;
    description: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    city: string;
    country_code: string | null;
    is_own: boolean;
};

export default function Show({ profile }: { profile: Profile }) {
    return (
        <AuthenticatedLayout>
            <Head title={profile.business_name} />

            <div className="mx-auto max-w-3xl space-y-6">
                <div>
                    <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                        Business
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold text-[#355B3E]">
                        {profile.business_name}
                    </h1>
                    <p className="mt-2 text-sm text-[#817969]">
                        {profile.business_type ?? 'Business'}
                        {profile.city ? ` · ${profile.city}` : ''}
                        {profile.country_code ? `, ${profile.country_code}` : ''}
                    </p>
                </div>

                <section className="rounded-xl border border-[#E6DCC8] bg-white p-6">
                    <p className="text-sm leading-6 text-[#493F35]">
                        {profile.description ?? 'No business description provided.'}
                    </p>
                    <dl className="mt-5 grid gap-4 text-sm text-[#493F35] sm:grid-cols-2">
                        <div>
                            <dt className="text-[#817969]">Phone</dt>
                            <dd>{profile.phone ?? 'Not specified'}</dd>
                        </div>
                        <div>
                            <dt className="text-[#817969]">Email</dt>
                            <dd>{profile.email ?? 'Not specified'}</dd>
                        </div>
                        <div className="sm:col-span-2">
                            <dt className="text-[#817969]">Address</dt>
                            <dd>{profile.address ?? 'Not specified'}</dd>
                        </div>
                    </dl>
                </section>

                {profile.is_own && (
                    <Link
                        href={route('business-profile.edit')}
                        className="inline-flex rounded-lg bg-[#355B3E] px-4 py-2 text-sm font-semibold text-white"
                    >
                        Edit business profile
                    </Link>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
