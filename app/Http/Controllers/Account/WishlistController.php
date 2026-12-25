<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Services\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class WishlistController extends Controller
{
    public function __construct(private readonly WishlistService $wishlist) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('shop/wishlist', $this->wishlist->listFor($user, $request));
    }

    public function toggle(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        /** @var Product $product */
        $product = Product::with('umkm')->findOrFail($request->integer('product_id'));

        try {
            $saved = $this->wishlist->toggle($user, $product);
        } catch (InvalidArgumentException $e) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', $saved
            ? ['type' => 'success', 'message' => "{$product->name} disimpan ke wishlist."]
            : ['type' => 'info', 'message' => "{$product->name} dihapus dari wishlist."]
        );

        return back();
    }

    public function moveToCart(Request $request, Product $product): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $this->wishlist->moveToCart($user, $product->load('umkm'));
        } catch (InvalidArgumentException $e) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "{$product->name} dipindahkan ke keranjang.",
        ]);

        return back();
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->wishlist->remove($user, $product->id);

        Inertia::flash('toast', ['type' => 'info', 'message' => "{$product->name} dihapus dari wishlist."]);

        return back();
    }
}
