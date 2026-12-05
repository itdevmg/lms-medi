import { useEffect, useState } from 'react';

const LOCKOUT_PATTERN = /(?:dalam|in)\s+(\d+)\s+(?:detik|seconds?)/i;

/**
 * Countdown tampilan untuk lockout login. Durasi berasal dari backend
 * (initialLockout atau pesan error throttle); frontend hanya menampilkan.
 */
export function useLockout(initial: number | null, errorMessage?: string) {
    const [remaining, setRemaining] = useState<number | null>(
        initial && initial > 0 ? initial : null,
    );

    useEffect(() => {
        if (!errorMessage) return;
        const match = errorMessage.match(LOCKOUT_PATTERN);
        setRemaining(match ? parseInt(match[1], 10) : null);
    }, [errorMessage]);

    const active = remaining !== null && remaining > 0;

    useEffect(() => {
        if (!active) return;
        const timer = setInterval(() => {
            setRemaining((prev) => (prev === null || prev <= 1 ? 0 : prev - 1));
        }, 1000);
        return () => clearInterval(timer);
    }, [active]);

    return { remaining, isLocked: active, justExpired: remaining === 0 };
}
