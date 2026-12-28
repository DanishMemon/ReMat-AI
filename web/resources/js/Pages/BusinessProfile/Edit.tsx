
import { FormEvent } from 'react';
import { Head, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type BusinessProfileData = {
    business_name: string;
    business_type: string;
    description: string;
    phone: string;
    address: string;
    city: string;
};

type BusinessProfileRecord = {
    business_name: string;
    business_type: string | null;
    description: string | null;
    phone: string | null;
    address: string | null;
    city: string;
} | null;

type Props = {
    profile: BusinessProfileRecord;
};

const BUSINESS_TYPES = [
    'Manufacturer',
    'Recycler',
    'Wholesaler',
    'Retailer',
    'Distributor',
    'Construction',
    'Textile',
    'Agriculture',
    'Other',
];

const PAKISTANI_CITIES = [
    'Abbottabad',
    'Attock',
    'Bahawalpur',
    'Bannu',
    'Chakwal',
    'Chiniot',
    'Dera Ghazi Khan',
    'Dera Ismail Khan',
    'Faisalabad',
    'Ghotki',
    'Gujranwala',
    'Gujrat',
    'Gwadar',
    'Hyderabad',
    'Islamabad',
    'Jacobabad',
    'Jhang',
    'Jhelum',
    'Karachi',
    'Kasur',
    'Khairpur',
    'Khanewal',
    'Kohat',
    'Lahore',
    'Larkana',
    'Mardan',
    'Mingora',
    'Mirpur',
    'Multan',
    'Muzaffarabad',
    'Nawabshah',
    'Nowshera',
    'Okara',
    'Peshawar',
    'Quetta',
    'Rahim Yar Khan',
    'Rawalpindi',
    'Sahiwal',
    'Sargodha',
    'Sheikhupura',
    'Shikarpur',
    'Sialkot',
    'Sukkur',
    'Tando Adam',
    'Thatta',
    'Turbat',
    'Vehari',
    'Wah Cantt',
];

const inputClass =
    'mt-1 block w-full rounded-lg border border-[#D8D2C5] bg-white px-3 py-2.5 text-sm text-[#493F35] shadow-sm outline-none transition focus:border-[#355B3E] focus:ring-2 focus:ring-[#A3B18A]/40';

const labelClass = 'block text-sm font-medium text-[#493F35]';

export default function Edit({ profile }: Props) {
    const { data, setData, put, processing, errors, recentlySuccessful } =
        useForm<BusinessProfileData>({
            business_name: profile?.business_name ?? '',
            business_type: profile?.business_type ?? '',
            description: profile?.description ?? '',
            phone: profile?.phone ?? '',
            address: profile?.address ?? '',
            city: profile?.city ?? '',
        });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        put(route('business-profile.update'));
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <p className="text-sm text-[#7B806B]">
                        Business settings
                    </p>
                    <h2 className="mt-1 text-xl font-semibold text-[#355B3E]">
                        Business Profile
                    </h2>
                </div>
            }
        >
            <Head title="Business Profile" />

            <div className="mx-auto max-w-5xl space-y-6">
                <div>
                    <h1 className="text-2xl font-semibold text-[#355B3E]">
                        Set up your business
                    </h1>
                    <p className="mt-2 text-sm leading-6 text-[#6B6257]">
                        Add your business details so ReMat AI can help connect
                        your business with relevant material listings and
                        requirements.
                    </p>
                </div>

                <form onSubmit={submit} className="space-y-6">
                    <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
                        <div className="mb-6 border-b border-[#EEE8DC] pb-4">
                            <h3 className="text-lg font-semibold text-[#355B3E]">
                                Business information
                            </h3>
                            <p className="mt-1 text-sm text-[#7A7166]">
                                Basic information about your organization.
                            </p>
                        </div>

                        <div className="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label
                                    htmlFor="business_name"
                                    className={labelClass}
                                >
                                    Business name *
                                </label>
                                <input
                                    id="business_name"
                                    value={data.business_name}
                                    onChange={(e) =>
                                        setData('business_name', e.target.value)
                                    }
                                    className={inputClass}
                                    maxLength={150}
                                    required
                                />
                                {errors.business_name && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {errors.business_name}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label
                                    htmlFor="business_type"
                                    className={labelClass}
                                >
                                    Business type
                                </label>
                                <select
                                    id="business_type"
                                    value={data.business_type}
                                    onChange={(e) =>
                                        setData('business_type', e.target.value)
                                    }
                                    className={inputClass}
                                >
                                    <option value="">
                                        Select business type
                                    </option>
                                    {BUSINESS_TYPES.map((type) => (
                                        <option key={type} value={type}>
                                            {type}
                                        </option>
                                    ))}
                                </select>
                                {errors.business_type && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {errors.business_type}
                                    </p>
                                )}
                            </div>

                            <div className="sm:col-span-2">
                                <label
                                    htmlFor="description"
                                    className={labelClass}
                                >
                                    Business description
                                </label>
                                <textarea
                                    id="description"
                                    value={data.description}
                                    onChange={(e) =>
                                        setData('description', e.target.value)
                                    }
                                    className={inputClass}
                                    rows={4}
                                    maxLength={5000}
                                    placeholder="Describe your business and the materials you commonly use or produce."
                                />
                                {errors.description && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {errors.description}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label htmlFor="phone" className={labelClass}>
                                    Contact phone
                                </label>
                                <input
                                    id="phone"
                                    type="tel"
                                    value={data.phone}
                                    onChange={(e) =>
                                        setData('phone', e.target.value)
                                    }
                                    className={inputClass}
                                    maxLength={30}
                                    placeholder="Business contact number"
                                />
                                {errors.phone && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {errors.phone}
                                    </p>
                                )}
                            </div>
                        </div>
                    </section>

                    <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
                        <div className="mb-6 border-b border-[#EEE8DC] pb-4">
                            <h3 className="text-lg font-semibold text-[#355B3E]">
                                Business location
                            </h3>
                            <p className="mt-1 text-sm text-[#7A7166]">
                                Select your Pakistani city and optionally
                                provide your street address.
                            </p>
                        </div>

                        <div className="grid gap-5 sm:grid-cols-2">
                            <div className="sm:col-span-2">
                                <label htmlFor="address" className={labelClass}>
                                    Street address
                                </label>
                                <textarea
                                    id="address"
                                    value={data.address}
                                    onChange={(e) =>
                                        setData('address', e.target.value)
                                    }
                                    className={inputClass}
                                    rows={2}
                                    maxLength={1000}
                                    placeholder="Street, building, or area"
                                />
                                {errors.address && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {errors.address}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label htmlFor="city" className={labelClass}>
                                    City *
                                </label>
                                <select
                                    id="city"
                                    value={data.city}
                                    onChange={(e) =>
                                        setData('city', e.target.value)
                                    }
                                    className={inputClass}
                                    required
                                >
                                    <option value="">Select city</option>
                                    {PAKISTANI_CITIES.map((city) => (
                                        <option key={city} value={city}>
                                            {city}
                                        </option>
                                    ))}
                                </select>
                                {errors.city && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {errors.city}
                                    </p>
                                )}
                            </div>
                        </div>
                    </section>

                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-sm text-[#7A7166]">
                            Fields marked * are required.
                        </p>

                        <div className="flex items-center gap-4">
                            {recentlySuccessful && (
                                <span className="text-sm font-medium text-[#355B3E]">
                                    Profile saved successfully.
                                </span>
                            )}

                            <button
                                type="submit"
                                disabled={processing}
                                className="rounded-lg bg-[#355B3E] px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#294831] disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {processing ? 'Saving...' : 'Save profile'}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
