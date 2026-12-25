<?php

namespace Tests\Feature\Shop;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_or_toggle_wishlist(): void
    {
        $product = Product::factory()->create();

        $this->get('/akun/wishlist')->assertRedirect('/login');
        $this->post('/akun/wishlist/toggle', ['product_id' => $product->id])->assertRedirect('/login');
        $this->post("/akun/wishlist/{$product->id}/ke-keranjang")->assertRedirect('/login');
        $this->delete("/akun/wishlist/{$product->id}")->assertRedirect('/login');
    }

    public function test_user_can_toggle_add_and_remove_product_in_wishlist(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Kue Apam Barabai']);

        $this->actingAs($user)
            ->post('/akun/wishlist/toggle', ['product_id' => $product->id])
            ->assertRedirect();

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        // Shared Inertia prop wishlistIds langsung memuat produk tersebut.
        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('wishlistIds', [$product->id]));

        // Toggle kedua menghapus produk dari wishlist.
        $this->actingAs($user)
            ->post('/akun/wishlist/toggle', ['product_id' => $product->id])
            ->assertRedirect();

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_wishlist_page_lists_only_published_products_of_current_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $published = Product::factory()->create(['name' => 'Amplang Tenggiri']);
        $pending = Product::factory()->pending()->create(['name' => 'Produk Belum Kurasi']);
        $otherProduct = Product::factory()->create(['name' => 'Kain Sasirangan']);

        Wishlist::create(['user_id' => $user->id, 'product_id' => $published->id]);
        Wishlist::create(['user_id' => $user->id, 'product_id' => $pending->id]);
        Wishlist::create(['user_id' => $otherUser->id, 'product_id' => $otherProduct->id]);

        $this->actingAs($user)
            ->get('/akun/wishlist')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('shop/wishlist')
                ->where('wishlistIds', [$published->id])
                ->where('totalSaved', 1)
                ->has('products.data', 1)
                ->where('products.data.0.id', $published->id)
                ->where('products.data.0.name', 'Amplang Tenggiri'));
    }

    public function test_wishlist_supports_stock_filter_and_price_sorting(): void
    {
        $user = User::factory()->create();
        $cheap = Product::factory()->create(['name' => 'Produk Murah', 'price' => 25000, 'stock' => 5]);
        $expensive = Product::factory()->create(['name' => 'Produk Mahal', 'price' => 150000, 'stock' => 8]);
        $soldOut = Product::factory()->outOfStock()->create(['name' => 'Produk Habis', 'price' => 10000]);

        Wishlist::create(['user_id' => $user->id, 'product_id' => $expensive->id]);
        Wishlist::create(['user_id' => $user->id, 'product_id' => $cheap->id]);
        Wishlist::create(['user_id' => $user->id, 'product_id' => $soldOut->id]);

        $this->actingAs($user)
            ->get('/akun/wishlist?urut=termurah&tersedia=1')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('totalSaved', 3)
                ->where('filters.urut', 'termurah')
                ->where('filters.tersedia', true)
                ->has('products.data', 2)
                ->where('products.data.0.id', $cheap->id)
                ->where('products.data.1.id', $expensive->id));

        $this->actingAs($user)
            ->get('/akun/wishlist?urut=termahal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.data.0.id', $expensive->id));
    }

    public function test_user_can_move_wishlisted_product_to_cart(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Madu Kelulut', 'stock' => 10]);

        Wishlist::create(['user_id' => $user->id, 'product_id' => $product->id]);

        $this->actingAs($user)
            ->post("/akun/wishlist/{$product->id}/ke-keranjang")
            ->assertRedirect();

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $this->assertSame(1, app(CartService::class)->count($user));
    }

    public function test_moving_out_of_stock_product_to_cart_keeps_it_in_wishlist(): void
    {
        $user = User::factory()->create();
        $soldOut = Product::factory()->outOfStock()->create();

        Wishlist::create(['user_id' => $user->id, 'product_id' => $soldOut->id]);

        $this->actingAs($user)
            ->post("/akun/wishlist/{$soldOut->id}/ke-keranjang")
            ->assertRedirect();

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'product_id' => $soldOut->id,
        ]);

        $this->assertSame(0, app(CartService::class)->count($user));
    }

    public function test_user_cannot_add_unpublished_product_to_wishlist(): void
    {
        $user = User::factory()->create();
        $pending = Product::factory()->pending()->create();

        $this->actingAs($user)
            ->post('/akun/wishlist/toggle', ['product_id' => $pending->id])
            ->assertRedirect();

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $user->id,
            'product_id' => $pending->id,
        ]);
    }

    public function test_user_can_remove_item_via_delete_endpoint_without_affecting_other_users(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = Product::factory()->create();

        Wishlist::create(['user_id' => $user->id, 'product_id' => $product->id]);
        Wishlist::create(['user_id' => $otherUser->id, 'product_id' => $product->id]);

        $this->actingAs($user)
            ->delete("/akun/wishlist/{$product->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $otherUser->id,
            'product_id' => $product->id,
        ]);
    }
}
