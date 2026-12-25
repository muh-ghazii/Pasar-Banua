import { Head, Link, router, usePage } from '@inertiajs/react';
import { Heart, MapPin, ShoppingBag, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ProductImage from '@/components/brand/product-visual';
import EmptyState from '@/components/shared/empty-state';
import Pagination from '@/components/shared/pagination';
import { RatingInline } from '@/components/shared/rating';
import WishlistButton from '@/components/shop/wishlist-button';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Paginated, ProductCardData } from '@/types/domain';

type WishlistFilters = {
    urut: string;
    tersedia: boolean;
};

type Props = {
    products: Paginated<ProductCardData>;
    filters: WishlistFilters;
    totalSaved: number;
};

export default function Wishlist({ products, filters, totalSaved }: Props) {
    const { cartCount } = usePage().props;

    function updateFilter(next: Partial<WishlistFilters>) {
        const merged = { ...filters, ...next };
        const params: Record<string, string> = {};

        if (merged.urut && merged.urut !== 'terbaru') {
            params.urut = merged.urut;
        }
        if (merged.tersedia) {
            params.tersedia = '1';
        }

        router.get('/akun/wishlist', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    return (
        <>
            <Head title="Wishlist saya" />
            <div className="container-page py-8 lg:py-12">
                <p className="eyebrow mb-2 text-teal">Akun</p>
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="font-heading text-3xl font-extrabold text-navy sm:text-4xl">
                            Wishlist saya
                        </h1>
                        <p className="mt-1.5 text-sm text-muted-foreground">
                            {totalSaved > 0
                                ? `${totalSaved} produk UMKM tersimpan. Pindahkan langsung ke keranjang kapan saja siap dibeli.`
                                : 'Simpan produk favorit agar mudah dibandingkan dan ditemukan kembali saat ingin membeli.'}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {cartCount > 0 && (
                            <Button asChild variant="outline" size="sm">
                                <Link href="/keranjang">
                                    <ShoppingBag className="size-4" />
                                    Keranjang ({cartCount})
                                </Link>
                            </Button>
                        )}
                        {totalSaved > 0 && (
                            <Button asChild variant="outline" size="sm">
                                <Link href="/produk">Jelajahi produk lain</Link>
                            </Button>
                        )}
                    </div>
                </div>

                {totalSaved > 0 && (
                    <div className="mt-7 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border/80 bg-card px-4 py-3">
                        <div className="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                aria-pressed={filters.tersedia}
                                onClick={() =>
                                    updateFilter({
                                        tersedia: !filters.tersedia,
                                    })
                                }
                                className={cn(
                                    'inline-flex h-9 items-center gap-2 rounded-full border px-3.5 text-xs font-semibold transition-colors',
                                    filters.tersedia
                                        ? 'border-teal bg-teal text-ivory'
                                        : 'border-border bg-ivory text-navy hover:border-navy/40',
                                )}
                            >
                                Stok tersedia saja
                            </button>
                            {filters.tersedia && (
                                <span className="text-xs text-muted-foreground">
                                    Menampilkan {products.total} dari{' '}
                                    {totalSaved} produk
                                </span>
                            )}
                        </div>

                        <div className="flex items-center gap-2">
                            <span className="text-xs font-medium text-muted-foreground">
                                Urutkan
                            </span>
                            <Select
                                value={filters.urut}
                                onValueChange={(value) =>
                                    updateFilter({ urut: value })
                                }
                            >
                                <SelectTrigger
                                    aria-label="Urutkan wishlist"
                                    className="h-9 w-44 bg-ivory text-xs font-semibold"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="terbaru">
                                        Terbaru disimpan
                                    </SelectItem>
                                    <SelectItem value="termurah">
                                        Harga termurah
                                    </SelectItem>
                                    <SelectItem value="termahal">
                                        Harga termahal
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                )}

                <div className="mt-7">
                    {totalSaved === 0 ? (
                        <EmptyState
                            icon={Heart}
                            title="Wishlist Anda masih kosong"
                            description="Ketuk ikon hati pada produk yang menarik untuk menyimpannya di sini."
                            action={
                                <Button asChild>
                                    <Link href="/produk">Jelajahi produk</Link>
                                </Button>
                            }
                        />
                    ) : products.data.length === 0 ? (
                        <EmptyState
                            icon={Heart}
                            title="Tidak ada produk yang cocok dengan filter"
                            description="Semua produk di wishlist Anda saat ini sedang habis stoknya."
                            action={
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        updateFilter({ tersedia: false })
                                    }
                                >
                                    Tampilkan semua ({totalSaved})
                                </Button>
                            }
                        />
                    ) : (
                        <>
                            <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                {products.data.map((product, i) => (
                                    <WishlistItemCard
                                        key={product.id}
                                        product={product}
                                        priority={i < 4}
                                    />
                                ))}
                            </div>
                            <Pagination
                                paginator={products}
                                className="mt-10"
                            />
                        </>
                    )}
                </div>
            </div>
        </>
    );
}

function WishlistItemCard({
    product,
    priority = false,
}: {
    product: ProductCardData;
    priority?: boolean;
}) {
    const [moving, setMoving] = useState(false);
    const [removing, setRemoving] = useState(false);
    const soldOut = product.stock < 1;
    const href = `/produk/${product.slug}`;

    function moveToCart() {
        if (soldOut || moving || removing) {
            return;
        }

        router.post(
            `/akun/wishlist/${product.id}/ke-keranjang`,
            {},
            {
                preserveScroll: true,
                onStart: () => setMoving(true),
                onFinish: () => setMoving(false),
            },
        );
    }

    function removeItem() {
        if (moving || removing) {
            return;
        }

        router.delete(`/akun/wishlist/${product.id}`, {
            preserveScroll: true,
            onStart: () => setRemoving(true),
            onFinish: () => setRemoving(false),
        });
    }

    return (
        <article className="group flex min-w-0 flex-col overflow-hidden rounded-2xl border border-border/80 bg-card transition-shadow hover:shadow-lift">
            <div className="relative aspect-[4/5] overflow-hidden bg-cream-200">
                <Link href={href} prefetch className="block size-full">
                    <ProductImage
                        src={product.image_url}
                        alt={product.image_alt}
                        name={product.name}
                        categorySlug={product.category?.slug}
                        icon={product.category?.icon}
                        priority={priority}
                        className="transition-transform duration-500 ease-out group-hover:scale-[1.03]"
                    />
                </Link>

                <div className="pointer-events-none absolute top-2.5 left-2.5 flex max-w-[calc(100%-4rem)] flex-col items-start gap-1.5">
                    {product.is_featured && (
                        <span className="rounded-md bg-navy/90 px-2 py-1 text-[0.62rem] font-bold tracking-wide text-cream uppercase">
                            Pilihan kurator
                        </span>
                    )}
                    {soldOut && (
                        <span className="rounded-md bg-ivory/95 px-2 py-1 text-[0.62rem] font-bold tracking-wide text-brick uppercase">
                            Stok habis
                        </span>
                    )}
                </div>

                <WishlistButton
                    productId={product.id}
                    productName={product.name}
                    className="absolute top-2.5 right-2.5 z-10"
                />
            </div>

            <div className="flex flex-1 flex-col p-4">
                {product.category && (
                    <p className="text-[0.7rem] font-semibold tracking-wide text-gold-700 uppercase">
                        {product.category.name}
                    </p>
                )}
                <h2 className="mt-1 line-clamp-2 font-heading text-[0.98rem] leading-snug font-bold text-navy">
                    <Link
                        href={href}
                        prefetch
                        className="hover:text-teal focus-visible:underline"
                    >
                        {product.name}
                    </Link>
                </h2>
                {product.umkm && (
                    <p className="mt-1 flex min-w-0 items-center gap-1 text-xs text-muted-foreground">
                        <span className="truncate">{product.umkm.name}</span>
                        <span aria-hidden="true">·</span>
                        <MapPin
                            className="size-3 shrink-0"
                            strokeWidth={1.75}
                        />
                        <span className="truncate">{product.umkm.city}</span>
                    </p>
                )}

                <div className="mt-3 flex flex-wrap items-end justify-between gap-2">
                    <p className="font-heading text-[1.08rem] font-extrabold text-navy">
                        {formatRupiah(product.price)}
                    </p>
                    <RatingInline
                        rating={product.rating}
                        count={product.reviews_count}
                    />
                </div>

                <p
                    className={cn(
                        'mt-1.5 text-xs',
                        soldOut
                            ? 'font-semibold text-brick'
                            : 'text-muted-foreground',
                    )}
                >
                    {soldOut
                        ? 'Stok sementara habis'
                        : `Tersedia · stok ${product.stock}`}
                </p>

                <div className="mt-auto flex items-center gap-2 pt-4">
                    <Button
                        type="button"
                        size="sm"
                        className="flex-1"
                        disabled={soldOut || moving || removing}
                        onClick={moveToCart}
                    >
                        {moving ? (
                            <Spinner className="size-4" />
                        ) : (
                            <ShoppingBag className="size-4" />
                        )}
                        {soldOut ? 'Stok habis' : 'Pindah ke Keranjang'}
                    </Button>
                    <Button
                        type="button"
                        size="icon-sm"
                        variant="outline"
                        disabled={moving || removing}
                        onClick={removeItem}
                        aria-label={`Hapus ${product.name} dari wishlist`}
                        className="shrink-0 text-muted-foreground hover:border-brick/40 hover:bg-brick/5 hover:text-brick"
                    >
                        {removing ? (
                            <Spinner className="size-3.5" />
                        ) : (
                            <Trash2 className="size-4" />
                        )}
                    </Button>
                </div>
            </div>
        </article>
    );
}
