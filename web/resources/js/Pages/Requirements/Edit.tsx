import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import FlashMessages from '../Materials/FlashMessages';
import MaterialRequirementForm, {
    MaterialCategory,
} from './MaterialRequirementForm';

type RequirementRecord = {
    id: number;
    material_category_id: number | null;
    title: string;
    description: string;
    material_name: string | null;
    required_properties: Record<string, unknown> | null;
    quantity: string | number;
    unit: string;
    max_price_per_unit: string | number | null;
    currency: string;
    acceptable_conditions: string[] | null;
    exchange_accepted: boolean;
    city: string;
    country_code: string | null;
    maximum_distance_km: string | number | null;
    needed_by: string | null;
    status: 'active' | 'fulfilled' | 'cancelled' | 'archived';
};

type Props = {
    requirement: RequirementRecord;
    categories: MaterialCategory[];
};

export default function Edit({ requirement, categories }: Props) {
    return (
        <AuthenticatedLayout>
            <Head title={`Edit ${requirement.title}`} />

            <div className="mx-auto max-w-5xl space-y-6">
                <FlashMessages />

                <div>
                    <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                        Your requirements
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                        Edit requirement
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm leading-6 text-[#817969]">
                        Update the requirement details for {requirement.title}.
                    </p>
                </div>

                <MaterialRequirementForm
                    categories={categories}
                    requirement={requirement}
                    submitLabel="Save changes"
                    method="put"
                    action={route('requirements.update', requirement.id)}
                />
            </div>
        </AuthenticatedLayout>
    );
}
