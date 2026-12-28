<?php

namespace Tests\Feature\Seller;

use App\Enums\UmkmStatus;
use App\Models\Product;
use App\Models\TrainingMaterial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SellerProfileStoryTrainingTest extends SellerTestCase
{
    /**
     * @return array<string, string>
     */
    private function bank(): array
    {
        return ['bank_name' => 'BRI', 'bank_account_number' => '1234-5678 90', 'bank_account_holder' => 'Siti Rahmah'];
    }

    public function test_bank_account_is_normalized_and_stored_encrypted(): void
    {
        $seller = $this->seller();

        $this->actingAs($seller)
            ->put('/seller/profil', ['name' => 'UMKM Baru', 'city' => 'Banjarmasin', 'phone' => '081234567890', ...$this->bank()])
            ->assertSessionHasNoErrors();

        $umkm = $seller->umkmProfile->fresh();
        $this->assertSame('1234567890', $umkm->bank_account_number);
        $this->assertNotSame('1234567890', DB::table('umkm_profiles')->where('id', $umkm->id)->value('bank_account_number'));
        $this->assertArrayNotHasKey('bank_account_number', $umkm->toArray());
    }

    public function test_bank_account_number_and_bank_must_be_valid(): void
    {
        $this->actingAs($this->seller())
            ->put('/seller/profil', [
                'name' => 'UMKM Baru', 'city' => 'Banjarmasin', 'phone' => '081234567890',
                'bank_name' => 'Bank Fiktif', 'bank_account_number' => '12ab', 'bank_account_holder' => 'Siti Rahmah',
            ])
            ->assertSessionHasErrors(['bank_name', 'bank_account_number']);
    }

    public function test_existing_seller_without_bank_account_must_fill_it_before_adding_products(): void
    {
        $seller = $this->seller([], fn ($f) => $f->withoutBankAccount());

        $this->actingAs($seller)->get('/seller')
            ->assertInertia(fn ($page) => $page->where('auth.user.umkm.has_bank_account', false));
        $this->actingAs($seller)->get('/seller/produk/tambah')->assertRedirect('/seller/profil');
        $this->actingAs($seller)->post('/seller/produk', [])->assertForbidden();
    }

    public function test_seller_can_update_profile_with_logo(): void
    {
        Storage::fake('public');
        $seller = $this->seller();
        $slug = $seller->umkmProfile->slug;

        $this->actingAs($seller)
            ->put('/seller/profil', [
                'name' => 'Dapur Amplang Kotabaru',
                'tagline' => 'Amplang renyah dari dapur keluarga',
                'description' => 'Usaha keluarga sejak 2015.',
                'city' => 'Kotabaru',
                'phone' => '081234567890',
                'whatsapp' => '081234567890',
                'instagram' => '@dapuramplang',
                ...$this->bank(),
                'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
            ])
            ->assertRedirect('/seller/profil')
            ->assertSessionHasNoErrors();

        $umkm = $seller->umkmProfile->fresh();
        $this->assertSame('Dapur Amplang Kotabaru', $umkm->name);
        $this->assertSame('dapuramplang', $umkm->instagram);
        $this->assertSame($slug, $umkm->slug);
        Storage::disk('public')->assertExists($umkm->logo_path);
    }

    public function test_profile_validation(): void
    {
        $seller = $this->seller();

        $this->actingAs($seller)
            ->put('/seller/profil', ['name' => '', 'city' => '', 'phone' => 'abc'])
            ->assertSessionHasErrors(['name', 'city', 'phone', 'bank_name', 'bank_account_number', 'bank_account_holder']);
    }

    public function test_rejected_umkm_is_resubmitted_after_profile_update(): void
    {
        $seller = $this->seller(['rejection_reason' => 'Kontak tidak valid.'], fn ($f) => $f->rejected());

        $this->actingAs($seller)
            ->put('/seller/profil', ['name' => 'UMKM Baru', 'city' => 'Banjarmasin', 'phone' => '081234567890', ...$this->bank()])
            ->assertSessionHasNoErrors();

        $umkm = $seller->umkmProfile->fresh();
        $this->assertSame(UmkmStatus::Pending, $umkm->status);
        $this->assertNull($umkm->rejection_reason);
    }

    public function test_seller_story_is_saved_unverified(): void
    {
        $seller = $this->seller();
        $product = Product::factory()->for($seller->umkmProfile, 'umkm')->create();
        $product->story()->create(['title' => 'Lama', 'body' => 'Isi lama', 'is_verified' => true]);

        $this->actingAs($seller)
            ->put("/seller/cerita/{$product->slug}", [
                'title' => 'Dari dapur kecil di tepi sungai',
                'body' => str_repeat('Cerita tentang proses pembuatan produk ini. ', 3),
                'material_note' => 'Ikan tenggiri dari nelayan setempat.',
            ])
            ->assertRedirect('/seller/cerita')
            ->assertSessionHasNoErrors();

        $story = $product->story()->first();
        $this->assertSame('Dari dapur kecil di tepi sungai', $story->title);
        $this->assertFalse($story->is_verified);

        $this->actingAs($seller)->delete("/seller/cerita/{$product->slug}")->assertRedirect('/seller/cerita');
        $this->assertNull($product->story()->first());
    }

    public function test_seller_can_complete_training(): void
    {
        $seller = $this->seller();
        $material = TrainingMaterial::create([
            'title' => 'Mulai berjualan',
            'slug' => 'mulai-berjualan',
            'content' => "## Alur\n- Daftar\n- Unggah produk",
        ]);

        $this->actingAs($seller)
            ->get('/seller/pelatihan/mulai-berjualan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('seller/training/show')->where('material.completed_at', null));

        $this->actingAs($seller)->post('/seller/pelatihan/mulai-berjualan/selesai')->assertRedirect();

        $this->assertTrue($seller->completedTrainings()->whereKey($material->id)->exists());

        $this->actingAs($seller)
            ->get('/seller/pelatihan')
            ->assertInertia(fn ($page) => $page->where('progress.completed', 1)->where('progress.total', 1));
    }

    public function test_unpublished_training_is_hidden(): void
    {
        $seller = $this->seller();
        TrainingMaterial::create(['title' => 'Draf', 'slug' => 'draf', 'content' => 'x', 'is_published' => false]);

        $this->actingAs($seller)->get('/seller/pelatihan/draf')->assertNotFound();
    }
}
