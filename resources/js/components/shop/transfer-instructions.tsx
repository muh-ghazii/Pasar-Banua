import { Check, Copy, Landmark, MessageCircle } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/format';
import type { OrderData, TransferAccount } from '@/types/domain';

function CopyRow({
    label,
    display,
    value,
}: {
    label: string;
    display: string;
    value: string;
}) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(value);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            toast.error('Gagal menyalin. Salin secara manual.');
        }
    };

    return (
        <div className="flex items-center justify-between gap-3">
            <div className="min-w-0">
                <dt className="text-xs text-muted-foreground">{label}</dt>
                <dd className="font-heading text-lg font-extrabold break-all text-navy">
                    {display}
                </dd>
            </div>
            <Button
                type="button"
                variant="outline"
                size="sm"
                onClick={copy}
                aria-label={`Salin ${label.toLowerCase()}`}
            >
                {copied ? <Check /> : <Copy />}
                {copied ? 'Tersalin' : 'Salin'}
            </Button>
        </div>
    );
}

/** Tujuan dan cara membayar pesanan yang ditransfer langsung ke penjual. */
export default function TransferInstructions({
    order,
    account,
    phone,
}: {
    order: OrderData;
    account: TransferAccount | null;
    phone?: string | null;
}) {
    const waNumber = phone?.replace(/\D/g, '').replace(/^0/, '62');

    return (
        <section className="rounded-2xl border border-gold/30 bg-gold-100/70 p-5">
            <h2 className="flex items-center gap-2 font-heading text-base font-bold text-navy">
                <Landmark className="size-4 text-teal" />
                Transfer ke rekening penjual
            </h2>

            {account ? (
                <>
                    <dl className="mt-4 grid gap-3 rounded-xl bg-card p-4">
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                Bank dan pemilik rekening
                            </dt>
                            <dd className="text-sm font-semibold text-navy">
                                {account.bank_name} a.n.{' '}
                                {account.account_holder}
                            </dd>
                        </div>
                        <CopyRow
                            label="Nomor rekening"
                            display={account.account_number}
                            value={account.account_number}
                        />
                        <CopyRow
                            label="Jumlah transfer"
                            display={formatRupiah(order.total)}
                            value={String(order.total)}
                        />
                    </dl>
                    {account.is_demo && (
                        <p className="mt-3 text-xs font-semibold text-pretty text-brick">
                            Ini rekening contoh untuk demo. Jangan mentransfer
                            uang sungguhan.
                        </p>
                    )}
                    <ol className="mt-3 list-decimal space-y-1 pl-4 text-sm text-pretty text-navy/80">
                        <li>
                            Transfer sesuai jumlah di atas dan tulis{' '}
                            <strong>{order.number}</strong> pada berita
                            transfer.
                        </li>
                        <li>Kirim bukti transfer kepada penjual.</li>
                        <li>
                            Penjual memeriksa dana yang masuk, lalu memproses
                            pesanan.
                        </li>
                    </ol>
                </>
            ) : (
                <p className="mt-3 text-sm text-pretty text-navy/80">
                    Penjual belum mengisi rekening. Hubungi penjual untuk
                    menanyakan cara membayar sebelum mentransfer.
                </p>
            )}

            {waNumber && (
                <Button asChild className="mt-4 w-full sm:w-auto">
                    <a
                        href={`https://wa.me/${waNumber}?text=${encodeURIComponent(
                            account
                                ? `Halo, saya sudah mentransfer ${formatRupiah(order.total)} untuk pesanan ${order.number}. Berikut buktinya.`
                                : `Halo, bagaimana cara membayar pesanan ${order.number}?`,
                        )}`}
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <MessageCircle />
                        {account
                            ? 'Kirim bukti lewat WhatsApp'
                            : 'Hubungi penjual'}
                    </a>
                </Button>
            )}
        </section>
    );
}
