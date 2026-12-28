<?php

namespace Tests\Feature\Auth;

use App\Models\UmkmProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'customer',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');
    }

    public function test_seller_registration_requires_bank_account(): void
    {
        $data = [
            'name' => 'Siti Rahmah',
            'email' => 'siti@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'seller',
            'umkm_name' => 'Dapur Siti',
            'city' => 'Banjarmasin',
            'phone' => '081234567890',
        ];

        $this->post(route('register.store'), $data)
            ->assertSessionHasErrors(['bank_name', 'bank_account_number', 'bank_account_holder']);
        $this->assertDatabaseCount('users', 0);

        $this->post(route('register.store'), $data + [
            'bank_name' => 'Bank Kalsel',
            'bank_account_number' => '0012345678',
            'bank_account_holder' => 'Siti Rahmah',
        ])->assertSessionHasNoErrors();

        $this->assertSame('0012345678', UmkmProfile::sole()->bank_account_number);
    }
}
