<?php

namespace App\Services;

use App\Http\Resources\ProductCardResource;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Manajemen wishlist produk milik pengguna yang sudah masuk.
 */
class WishlistService
{
    public const SORTS = ['terbaru', 'termurah', 'termahal'];

    public function __construct(private readonly CartService $cart) {}

    /**
     * Daftar ID produk tayang yang tersimpan di wishlist pengguna.
     *
     * @return array<int, int>
     */
    public function productIds(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return Wishlist::query()
            ->where('user_id', $user->id)
            ->whereHas('product', fn ($q) => $q->published())
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Tambah produk ke wishlist bila belum ada, atau hapus bila sudah tersimpan.
     * Mengembalikan true bila produk kini tersimpan, false bila dihapus.
     */
    public function toggle(User $user, Product $product): bool
    {
        $existing = Wishlist::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return false;
        }

        if (! $product->isPublished()) {
            throw new InvalidArgumentException('Produk tidak tersedia untuk disimpan ke wishlist.');
        }

        Wishlist::query()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        return true;
    }

    /**
     * Hapus produk tertentu dari wishlist pengguna.
     */
    public function remove(User $user, int $productId): bool
    {
        return Wishlist::query()
            ->where('user_id', $user->id)
            ->where('product_id', $productId)
            ->delete() > 0;
    }

    /**
     * Pindahkan produk dari wishlist ke keranjang dalam satu transaksi.
     */
    public function moveToCart(User $user, Product $product): void
    {
        $exists = Wishlist::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->exists();

        if (! $exists) {
            throw new InvalidArgumentException('Produk tidak ditemukan di wishlist Anda.');
        }

        DB::transaction(function () use ($user, $product): void {
            $this->cart->add($user, $product, 1);

            Wishlist::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->delete();
        });
    }

    /**
     * Daftar produk wishlist yang masih tayang beserta dukungan filter stok & pengurutan.
     *
     * @return array{
     *     products: LengthAwarePaginator<int, array<mixed>>,
     *     filters: array{urut: string, tersedia: bool},
     *     totalSaved: int,
     * }
     */
    public function listFor(User $user, Request $request, int $perPage = 12): array
    {
        $sort = in_array($request->query('urut'), self::SORTS, true)
            ? (string) $request->query('urut')
            : 'terbaru';
        $inStockOnly = $request->boolean('tersedia');

        $baseQuery = Product::query()
            ->published()
            ->join('wishlists', 'wishlists.product_id', '=', 'products.id')
            ->where('wishlists.user_id', $user->id);

        $totalSaved = (clone $baseQuery)->count();

        $query = (clone $baseQuery)->withCardData();

        if ($inStockOnly) {
            $query->where('products.stock', '>', 0);
        }

        match ($sort) {
            'termurah' => $query->orderBy('products.price')->orderByDesc('wishlists.id'),
            'termahal' => $query->orderByDesc('products.price')->orderByDesc('wishlists.id'),
            default => $query->orderByDesc('wishlists.created_at')->orderByDesc('wishlists.id'),
        };

        $products = $query
            ->select('products.*')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Product $p): array => ProductCardResource::make($p)->resolve());

        return [
            'products' => $products,
            'filters' => [
                'urut' => $sort,
                'tersedia' => $inStockOnly,
            ],
            'totalSaved' => $totalSaved,
        ];
    }
}
