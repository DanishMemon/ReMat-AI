type Props = {
    src?: string | null;
    alt: string;
    className?: string;
};

export default function FeaturedImageThumb({ src, alt, className = 'h-12 w-12' }: Props) {
    if (!src) {
        return (
            <div
                className={`flex shrink-0 items-center justify-center rounded-lg bg-[#EFE8D8] text-[10px] font-medium uppercase tracking-wide text-[#817969] ${className}`}
            >
                No photo
            </div>
        );
    }

    return (
        <img
            src={src}
            alt={alt}
            className={`shrink-0 rounded-lg object-cover ${className}`}
        />
    );
}
