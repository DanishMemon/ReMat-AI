import { Link } from '@inertiajs/react';

function whatsappUrl(phone: string | null | undefined): string | null {
    if (!phone) {
        return null;
    }

    let digits = phone.replace(/\D/g, '');

    if (digits.startsWith('0')) {
        digits = `92${digits.slice(1)}`;
    }

    return digits === '' ? null : `https://wa.me/${digits}`;
}

function WhatsAppIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" aria-hidden="true" fill="currentColor">
            <path d="M12.04 2C6.58 2 2.15 6.4 2.15 11.83c0 1.74.46 3.44 1.34 4.94L2 22l5.39-1.41a10 10 0 0 0 4.65 1.18h.01c5.46 0 9.89-4.4 9.89-9.83C21.94 6.4 17.5 2 12.04 2Zm5.76 13.98c-.24.68-1.4 1.3-1.94 1.34-.5.04-1.12.06-1.81-.11-.42-.11-.95-.31-1.64-.6-2.89-1.25-4.77-4.16-4.92-4.35-.14-.2-1.18-1.57-1.18-3 0-1.42.75-2.12 1.01-2.41.27-.29.58-.36.78-.36h.56c.18 0 .42-.07.66.5.24.58.82 2 .89 2.15.07.14.12.31.02.5-.1.2-.14.31-.28.48-.14.16-.3.37-.42.5-.14.14-.28.29-.12.56.16.28.7 1.15 1.5 1.86 1.03.92 1.9 1.2 2.17 1.34.27.13.43.11.59-.07.16-.18.68-.79.86-1.06.18-.27.36-.22.61-.13.24.09 1.54.73 1.8.86.27.13.44.2.51.31.06.11.06.64-.18 1.32Z" />
        </svg>
    );
}

function EmailIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.8">
            <rect x="3.5" y="5.5" width="17" height="13" rx="2" />
            <path d="m4.5 7.5 7.5 6 7.5-6" />
        </svg>
    );
}

export default function BusinessContactActions({
    businessProfileId,
    phone,
    email,
}: {
    businessProfileId: number | null | undefined;
    phone: string | null | undefined;
    email: string | null | undefined;
}) {
    const phoneUrl = whatsappUrl(phone);

    return (
        <div className="flex flex-wrap gap-2">
            {businessProfileId ? (
                <Link
                    href={route('businesses.show', businessProfileId)}
                    className="inline-flex items-center rounded-lg bg-[#355B3E] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#29482F]"
                >
                    View Business
                </Link>
            ) : null}
            {phoneUrl ? (
                <a
                    href={phoneUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-[#E6DCC8] px-3 py-2 text-xs font-semibold text-[#355B3E] transition hover:bg-[#FAF7F0]"
                >
                    <WhatsAppIcon />
                    WhatsApp
                </a>
            ) : (
                <span className="inline-flex items-center gap-1.5 rounded-lg border border-[#E6DCC8] px-3 py-2 text-xs font-semibold text-[#817969] opacity-50">
                    <WhatsAppIcon />
                    WhatsApp
                </span>
            )}
            {email ? (
                <a
                    href={`mailto:${email}`}
                    className="inline-flex items-center gap-1.5 rounded-lg border border-[#E6DCC8] px-3 py-2 text-xs font-semibold text-[#355B3E] transition hover:bg-[#FAF7F0]"
                >
                    <EmailIcon />
                    Email
                </a>
            ) : (
                <span className="inline-flex items-center gap-1.5 rounded-lg border border-[#E6DCC8] px-3 py-2 text-xs font-semibold text-[#817969] opacity-50">
                    <EmailIcon />
                    Email
                </span>
            )}
        </div>
    );
}
