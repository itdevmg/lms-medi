import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { cn } from 'cn';
import { useSidebar } from '@/core/components/ui/sidebar';
import { useNavigation } from '@/core/hooks/use-navigation';

/** Jumlah tujuan utama di bar bawah; sisanya lewat tombol Menu (sidebar). */
const MAX_ITEMS = 4;

/**
 * Navigasi bawah untuk layar ponsel (mudah dijangkau ibu jari). Tujuan diambil dari menu yang boleh dilihat
 * pengguna, sehingga peserta melihat Dashboard & Course Saya sedangkan pengelola tetap bisa membuka semua menu lewat Menu.
 */
export function BottomNav() {
    const { url } = usePage();
    const { toggleSidebar } = useSidebar();
    const items = useNavigation()
        .flatMap((group) => group.items)
        .slice(0, MAX_ITEMS);

    const itemClass = 'flex min-h-14 min-w-14 flex-1 flex-col items-center justify-center gap-0.5 px-2 text-[11px] font-medium';

    return (
        <nav
            aria-label="Navigasi utama"
            className="fixed inset-x-0 bottom-0 z-30 flex border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-xs md:hidden"
        >
            {items.map((item) => {
                const active = url === item.url || url.startsWith(`${item.url}/`) || url.startsWith(`${item.url}?`);

                return (
                    <Link key={item.key} href={item.url} className={cn(itemClass, active ? 'text-primary' : 'text-muted-foreground')} aria-current={active ? 'page' : undefined}>
                        <item.icon className="size-5" />
                        <span className="max-w-full truncate">{item.title}</span>
                    </Link>
                );
            })}
            <button type="button" onClick={toggleSidebar} className={cn(itemClass, 'text-muted-foreground')}>
                <Menu className="size-5" />
                Menu
            </button>
        </nav>
    );
}
