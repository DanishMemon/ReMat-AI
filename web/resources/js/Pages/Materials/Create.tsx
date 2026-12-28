import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import FlashMessages from './FlashMessages';
import MaterialListingForm, {
    MaterialCategory,
} from './MaterialListingForm';

type Defaults = {
    city?: string | null;
    country_code?: string | null;
    address?: string | null;
    latitude?: string | number | null;
    longitude?: string | number | null;
    currency?: string | null;
    status?: string | null;
    exchange_allowed?: boolean;
};

type Props = {
    categories: MaterialCategory[];
    defaults: Defaults;
};

export default function Create({ categories, defaults }: Props) {
    return (
        <AuthenticatedLayout>
            <Head title="Add material" />

            <div className="mx-auto max-w-5xl space-y-6">
                <FlashMessages />

                <div>
                    <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                        Your materials
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                        Add material
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm leading-6 text-[#817969]">
                        List surplus material so other businesses can reuse it.
                    </p>
                </div>

                <MaterialListingForm
                    categories={categories}
                    defaults={defaults}
                    submitLabel="Create listing"
                    method="post"
                    action={route('materials.store')}
                />
            </div>
        </AuthenticatedLayout>
    );
}
