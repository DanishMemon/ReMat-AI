import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import FlashMessages from '../Materials/FlashMessages';
import MaterialRequirementForm, {
    MaterialCategory,
} from './MaterialRequirementForm';

type Defaults = {
    city?: string | null;
    country_code?: string | null;
    currency?: string | null;
    status?: string | null;
    exchange_accepted?: boolean;
};

type Props = {
    categories: MaterialCategory[];
    defaults: Defaults;
};

export default function Create({ categories, defaults }: Props) {
    return (
        <AuthenticatedLayout>
            <Head title="Add requirement" />

            <div className="mx-auto max-w-5xl space-y-6">
                <FlashMessages />

                <div>
                    <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#78915D]">
                        Your requirements
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight text-[#355B3E]">
                        Add requirement
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm leading-6 text-[#817969]">
                        Describe the material your business needs to purchase or
                        obtain through exchange.
                    </p>
                </div>

                <MaterialRequirementForm
                    categories={categories}
                    defaults={defaults}
                    submitLabel="Create requirement"
                    method="post"
                    action={route('requirements.store')}
                />
            </div>
        </AuthenticatedLayout>
    );
}
