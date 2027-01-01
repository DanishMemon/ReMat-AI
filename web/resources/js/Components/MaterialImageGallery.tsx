type GalleryImage = {
    path: string;
    url: string;
};

type Props = {
    featuredImageUrl?: string | null;
    galleryImages?: GalleryImage[];
    title: string;
};

export default function MaterialImageGallery({
    featuredImageUrl,
    galleryImages = [],
    title,
}: Props) {
    if (!featuredImageUrl && galleryImages.length === 0) {
        return (
            <div className="mb-6 flex h-56 items-center justify-center rounded-xl bg-[#EFE8D8] text-sm text-[#817969]">
                No photos added yet
            </div>
        );
    }

    return (
        <div className="mb-6 space-y-3">
            {featuredImageUrl && (
                <img
                    src={featuredImageUrl}
                    alt={title}
                    className="h-72 w-full rounded-xl object-cover"
                />
            )}
            {galleryImages.length > 0 && (
                <div>
                    <p className="mb-2 text-xs font-semibold uppercase tracking-wider text-[#817969]">
                        Gallery
                    </p>
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {galleryImages.map((image) => (
                            <a
                                key={image.path}
                                href={image.url}
                                target="_blank"
                                rel="noreferrer"
                                className="overflow-hidden rounded-xl border border-[#E6DCC8]"
                            >
                                <img src={image.url} alt="" className="h-24 w-full object-cover" />
                            </a>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}
