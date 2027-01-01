import { ChangeEvent, useEffect, useMemo } from 'react';

export type GalleryImage = {
    path: string;
    url: string;
};

type Props = {
    featuredImageUrl?: string | null;
    galleryImages?: GalleryImage[];
    featuredImage: File | null;
    galleryFiles: File[];
    removeFeatured: boolean;
    removeGallery: string[];
    errors: Record<string, string | undefined>;
    onFeaturedChange: (file: File | null) => void;
    onGalleryChange: (files: File[]) => void;
    onRemoveFeatured: (value: boolean) => void;
    onToggleRemoveGallery: (path: string) => void;
};

const MAX_GALLERY = 8;

export default function ImageUploadFields({
    featuredImageUrl,
    galleryImages = [],
    featuredImage,
    galleryFiles,
    removeFeatured,
    removeGallery,
    errors,
    onFeaturedChange,
    onGalleryChange,
    onRemoveFeatured,
    onToggleRemoveGallery,
}: Props) {
    const featuredPreview = useMemo(
        () => (featuredImage ? URL.createObjectURL(featuredImage) : null),
        [featuredImage],
    );
    const galleryPreviews = useMemo(
        () => galleryFiles.map((file) => ({ file, url: URL.createObjectURL(file) })),
        [galleryFiles],
    );

    useEffect(() => {
        return () => {
            if (featuredPreview) {
                URL.revokeObjectURL(featuredPreview);
            }
            galleryPreviews.forEach((preview) => URL.revokeObjectURL(preview.url));
        };
    }, [featuredPreview, galleryPreviews]);

    const keptGallery = galleryImages.filter((image) => !removeGallery.includes(image.path));
    const remainingSlots = Math.max(0, MAX_GALLERY - keptGallery.length);
    const showExistingFeatured = Boolean(featuredImageUrl) && !removeFeatured && !featuredPreview;

    const onFeaturedInput = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0] ?? null;
        onFeaturedChange(file);
        if (file) {
            onRemoveFeatured(false);
        }
    };

    const onGalleryInput = (event: ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(event.target.files ?? []).slice(0, remainingSlots);
        onGalleryChange(files);
    };

    return (
        <section className="rounded-2xl border border-[#E6DCC8] bg-white p-5 shadow-sm sm:p-7">
            <div className="mb-6 border-b border-[#EEE8DC] pb-4">
                <h3 className="text-lg font-semibold text-[#355B3E]">Photos</h3>
                <p className="mt-1 text-sm text-[#7A7166]">
                    Add one featured image for cards and search, plus up to 8 gallery photos.
                    JPG, PNG, or WebP, 4 MB each.
                </p>
            </div>

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
                <div>
                    <label htmlFor="featured_image" className="block text-sm font-medium text-[#493F35]">
                        Featured image
                    </label>
                    <div className="mt-3 overflow-hidden rounded-xl border border-dashed border-[#D8D2C5] bg-[#FAF7F0]">
                        {featuredPreview || showExistingFeatured ? (
                            <img
                                src={featuredPreview ?? featuredImageUrl ?? ''}
                                alt="Featured preview"
                                className="h-52 w-full object-cover"
                            />
                        ) : (
                            <div className="flex h-52 items-center justify-center text-sm text-[#817969]">
                                No featured image yet
                            </div>
                        )}
                    </div>
                    <input
                        id="featured_image"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        onChange={onFeaturedInput}
                        className="mt-3 block w-full text-sm text-[#493F35] file:mr-3 file:rounded-lg file:border-0 file:bg-[#355B3E] file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white"
                    />
                    {featuredImageUrl && !featuredImage && (
                        <label className="mt-3 flex items-center gap-2 text-sm text-[#493F35]">
                            <input
                                type="checkbox"
                                checked={removeFeatured}
                                onChange={(event) => onRemoveFeatured(event.target.checked)}
                                className="rounded border-[#D8D2C5] text-[#355B3E] focus:ring-[#A3B18A]"
                            />
                            Remove current featured image
                        </label>
                    )}
                    {errors.featured_image && (
                        <p className="mt-2 text-sm text-red-600">{errors.featured_image}</p>
                    )}
                </div>

                <div>
                    <label htmlFor="gallery_images" className="block text-sm font-medium text-[#493F35]">
                        Image gallery
                    </label>
                    <p className="mt-1 text-xs text-[#817969]">
                        {keptGallery.length + galleryFiles.length} of {MAX_GALLERY} photos
                    </p>
                    <div className="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        {galleryImages.map((image) => {
                            const marked = removeGallery.includes(image.path);

                            return (
                                <div
                                    key={image.path}
                                    className={`overflow-hidden rounded-xl border ${
                                        marked ? 'border-[#875C49] opacity-50' : 'border-[#E6DCC8]'
                                    }`}
                                >
                                    <img src={image.url} alt="" className="h-24 w-full object-cover" />
                                    <button
                                        type="button"
                                        onClick={() => onToggleRemoveGallery(image.path)}
                                        className="w-full px-2 py-1.5 text-xs font-semibold text-[#875C49] hover:bg-[#FAF7F0]"
                                    >
                                        {marked ? 'Keep photo' : 'Remove'}
                                    </button>
                                </div>
                            );
                        })}
                        {galleryPreviews.map((preview) => (
                            <div
                                key={preview.url}
                                className="overflow-hidden rounded-xl border border-[#A3B18A]"
                            >
                                <img src={preview.url} alt="" className="h-24 w-full object-cover" />
                                <p className="px-2 py-1.5 text-center text-xs text-[#355B3E]">New</p>
                            </div>
                        ))}
                    </div>
                    <input
                        id="gallery_images"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        disabled={remainingSlots === 0}
                        onChange={onGalleryInput}
                        className="mt-3 block w-full text-sm text-[#493F35] file:mr-3 file:rounded-lg file:border-0 file:bg-[#355B3E] file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white disabled:opacity-50"
                    />
                    {errors.gallery_images && (
                        <p className="mt-2 text-sm text-red-600">{errors.gallery_images}</p>
                    )}
                    {errors['gallery_images.0'] && (
                        <p className="mt-2 text-sm text-red-600">{errors['gallery_images.0']}</p>
                    )}
                </div>
            </div>
        </section>
    );
}
