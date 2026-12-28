import { usePage } from '@inertiajs/react';

export default function FlashMessages() {
    const { flash } = usePage().props;

    if (!flash?.success && !flash?.error && !flash?.warning) {
        return null;
    }

    return (
        <div className="space-y-3">
            {flash.success && (
                <div className="rounded-xl border border-[#A3B18A] bg-[#E9EFE3] px-4 py-3 text-sm font-medium text-[#355B3E]">
                    {flash.success}
                </div>
            )}
            {flash.warning && (
                <div className="rounded-xl border border-[#E6DCC8] bg-[#F5EBD5] px-4 py-3 text-sm font-medium text-[#80652E]">
                    {flash.warning}
                </div>
            )}
            {flash.error && (
                <div className="rounded-xl border border-[#E6DCC8] bg-[#F3E8E2] px-4 py-3 text-sm font-medium text-[#875C49]">
                    {flash.error}
                </div>
            )}
        </div>
    );
}
