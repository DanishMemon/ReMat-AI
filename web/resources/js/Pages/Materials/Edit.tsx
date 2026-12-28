import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import FlashMessages from './FlashMessages';
import MaterialListingForm, {
    MaterialCategory,
} from './MaterialListingForm';

type ListingRecord = {
    id: number;
    material_category_id: number;
    title: string;
    description: string;
    material_name: string;
    material_properties: Record<string, unknown> | null;
    quantity: string | number;
    unit: string;
    condition: string | null;
    price_per_unit: string | number | null;
    currency: string;
    exchange_allowed: boolean;
    minimum_order_quantity: string | number | null;
    city: string;
    country_code: string | null;
    address: string | null;
    latitude: string | number | null;
    longitude: string | number | null;
    available_from: string | null;
    available_until: string | null;
    status: 'active' | 'reserved' | 'completed' | 'archived';
};

type Props = {
    listing: ListingRecord;
    categories: MaterialCategory[];
};

export default function Edit({ listing, categories }: Props) {
    return (
        <AuthenticatedLayout>
            <Head title={`Edit ${listing.title}`} />

            <div className="mx-auto max-w-5xl space-y-6">
                <FlashMessages />

                <div>
                    <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                        Your materials
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                        Edit material
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm leading-6 text-[#817969]">
                        Update the listing details for {listing.title}.
                    </p>
                </div>

                {listing.status === 'archived' && (
                    <div className="rounded-xl border border-[#E6DCC8] bg-[#F3E8E2] px-4 py-3 text-sm text-[#875C49]">
                        This listing is archived. You can still update its
                        details or restore it by changing the status.
                    </div>
                )}

                <MaterialListingForm
                    categories={categories}
                    listing={listing}
                    submitLabel="Save changes"
                    method="put"
                    action={route('materials.update', listing.id)}
                />
            </div>
        </AuthenticatedLayout>
    );
}
