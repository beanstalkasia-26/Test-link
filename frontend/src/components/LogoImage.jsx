import { useState } from 'react';

// A logo in a row of grey logos: its own colours show while the pointer is on it, or its link has the keyboard.
// The colour file is fetched only then.
export default function LogoImage({ image, alt, loading = 'lazy' }) {
    const [colour, setColour] = useState(false);
    const show = () => setColour(true);
    const hide = () => setColour(false);

    return (
        <img
            src={(colour && image?.colour) || image?.src}
            width={image?.width}
            height={image?.height}
            alt={alt}
            loading={loading}
            className={colour ? 'is-colour' : undefined}
            onPointerEnter={show}
            onPointerLeave={hide}
            ref={(img) => {
                const link = img?.closest('a');
                if (!link) return undefined;
                link.addEventListener('focus', show);
                link.addEventListener('blur', hide);
                return () => {
                    link.removeEventListener('focus', show);
                    link.removeEventListener('blur', hide);
                };
            }}
        />
    );
}
