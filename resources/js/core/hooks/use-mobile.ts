import * as React from 'react';

const MOBILE_BREAKPOINT = 768;

const query = () => `(max-width: ${MOBILE_BREAKPOINT - 1}px)`;

/** Layar ponsel (< 768 px). Nilai awal dibaca sinkron agar halaman tidak berkedip dari desktop ke mobile. */
export function useIsMobile() {
    const [isMobile, setIsMobile] = React.useState<boolean>(
        () => typeof window !== 'undefined' && window.matchMedia(query()).matches,
    );

    React.useEffect(() => {
        const mql = window.matchMedia(query());
        const onChange = () => setIsMobile(mql.matches);
        mql.addEventListener('change', onChange);
        onChange();

        return () => mql.removeEventListener('change', onChange);
    }, []);

    return isMobile;
}
