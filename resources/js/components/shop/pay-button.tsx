import { router } from '@inertiajs/react';
import { CreditCard } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

/** Membuka halaman pembayaran Midtrans untuk satu pesanan. */
export default function PayButton({
    orderNumber,
    size = 'default',
}: {
    orderNumber: string;
    size?: 'default' | 'sm';
}) {
    const [processing, setProcessing] = useState(false);

    return (
        <Button
            size={size}
            disabled={processing}
            onClick={() =>
                router.post(
                    `/akun/pesanan/${orderNumber}/bayar`,
                    {},
                    {
                        onStart: () => setProcessing(true),
                        onFinish: () => setProcessing(false),
                    },
                )
            }
        >
            {processing ? <Spinner /> : <CreditCard />}
            Bayar sekarang
        </Button>
    );
}
