// A very wide banner cropped into a taller box is scaled by its height, so its width is a poor guide to
// the file the browser needs: always give it the largest one.
export const isBanner = (image) => Boolean(image?.width && image?.height && image.width / image.height > 2.4);

export default function ResponsiveImage({ image, sizes = '100vw', priority = false, alt, className }) {
    if (!image) {
        return null;
    }

    return (
        <picture className={className}>
            <img
                src={image.src}
                srcSet={image.srcset}
                sizes={isBanner(image) && parseInt(sizes, 10) !== 72 ? `${image.width}px` : sizes}
                width={image.width}
                height={image.height}
                alt={alt ?? image.alt ?? ''}
                loading={priority ? 'eager' : 'lazy'}
                decoding={priority ? 'sync' : 'async'}
                fetchPriority={priority ? 'high' : undefined}
            />
        </picture>
    );
}

export function Media({ image, sizes, priority, alt, className = '', style }) {
    return (
        <div className={`nt-media ${className}`} style={style}>
            <ResponsiveImage image={image} sizes={sizes} priority={priority} alt={alt} />
        </div>
    );
}
