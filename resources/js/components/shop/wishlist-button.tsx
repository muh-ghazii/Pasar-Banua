import { router, usePage } from '@inertiajs/react';
import { Heart } from 'lucide-react';
import { useState, type MouseEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

type WishlistButtonProps = {
    productId: number;
    productName: string;
    variant?: 'icon' | 'button';
    disabled?: boolean;
    className?: string;
};

/**
 * Tombol simpan/hapus produk dari wishlist pengguna.
 * Tamu yang belum masuk akan diarahkan ke halaman login oleh middleware auth.
 */
export default function WishlistButton({
    productId,
    productName,
    variant = 'icon',
    disabled = false,
    className,
}: WishlistButtonProps) {
    const { wishlistIds } = usePage().props;
    const [busy, setBusy] = useState(false);
    const saved = wishlistIds.includes(productId);

    function toggle(event: MouseEvent<HTMLButtonElement>) {
        event.preventDefault();
        event.stopPropagation();

        if (disabled || busy) {
            return;
        }

        router.post(
            '/akun/wishlist/toggle',
            { product_id: productId },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
            },
        );
    }

    const label = saved
        ? `Hapus ${productName} dari wishlist`
        : `Simpan ${productName} ke wishlist`;

    if (variant === 'button') {
        return (
            <Button
                type="button"
                size="lg"
                variant="outline"
                disabled={disabled || busy}
                aria-pressed={saved}
                onClick={toggle}
                className={cn(
                    saved &&
                        'border-brick/40 bg-brick/5 text-brick hover:bg-brick/10 hover:text-brick',
                    className,
                )}
            >
                {busy ? (
                    <Spinner className="size-4" />
                ) : (
                    <Heart
                        className={cn('size-4', saved && 'fill-current')}
                        strokeWidth={2}
                    />
                )}
                {saved ? 'Tersimpan di Wishlist' : 'Simpan ke Wishlist'}
            </Button>
        );
    }

    return (
        <button
            type="button"
            onClick={toggle}
            disabled={disabled || busy}
            aria-label={label}
            aria-pressed={saved}
            className={cn(
                'flex size-9 items-center justify-center rounded-full bg-ivory/95 shadow-sm backdrop-blur-xs transition-[background-color,color,transform] hover:bg-ivory focus-visible:ring-[3px] focus-visible:ring-primary/30 active:scale-95 disabled:opacity-60 sm:size-10',
                saved ? 'text-brick' : 'text-navy/75 hover:text-brick',
                className,
            )}
        >
            {busy ? (
                <Spinner className="size-4" />
            ) : (
                <Heart
                    className={cn('size-[18px]', saved && 'fill-current')}
                    strokeWidth={2}
                />
            )}
        </button>
    );
}
