import { router, usePage } from '@inertiajs/react';
import { useEffect } from 'react';

const INTERVAL_MS = 10000;

/** Halaman formulir tidak disegarkan agar isian pengguna tidak terganggu. */
const FORM_PAGES = new Set([
    'admin/training-form',
    'seller/products/create',
    'seller/products/edit',
    'seller/profile',
    'seller/stories/edit',
    'shop/checkout',
]);

/**
 * Segarkan data halaman secara berkala sehingga perubahan dari akun lain
 * (persetujuan admin, status pesanan, stok) tampil tanpa refresh.
 */
export function useLiveData(): void {
    const { component } = usePage();
    const enabled =
        !FORM_PAGES.has(component) && !component.startsWith('settings/');

    useEffect(() => {
        if (!enabled) {
            return;
        }

        let cancelPending: (() => void) | null = null;

        const refresh = () => {
            if (document.hidden || cancelPending) {
                return;
            }

            router.reload({
                preserveErrors: true,
                onCancelToken: (token) => {
                    cancelPending = () => token.cancel();
                },
                onFinish: () => {
                    cancelPending = null;
                },
                // Gangguan sesaat cukup dicoba lagi pada putaran berikutnya.
                onHttpException: () => false,
                onNetworkError: () => false,
            });
        };

        // Respons yang diminta sebelum sebuah aksi bisa berisi data lama.
        const stopListening = router.on('start', (event) => {
            if (event.detail.visit.method !== 'get') {
                cancelPending?.();
            }
        });

        const timer = window.setInterval(refresh, INTERVAL_MS);
        document.addEventListener('visibilitychange', refresh);

        return () => {
            window.clearInterval(timer);
            document.removeEventListener('visibilitychange', refresh);
            stopListening();
            cancelPending?.();
        };
    }, [enabled, component]);
}
