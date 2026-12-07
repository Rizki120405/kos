<?php

namespace Tests\Feature;

use App\Models\ProductKamarKosan;
use App\Models\ProductKamarImageKosan;
use App\Models\ProductKosan;
use App\Models\Tamu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantPublicExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_site_shows_only_the_primary_kost(): void
    {
        $primary = $this->createKost('Kost Utama', 'kost-utama');
        $this->createKost('Kost Lain', 'kost-lain');

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Kost Utama')
            ->assertSeeText('KosKu')
            ->assertDontSeeText('Kost Lain');

        $this->get(route('kosan.index'))
            ->assertRedirect(route('home') . '#tentang');

        $this->get(route('kosan.detail', 'kost-lain'))
            ->assertRedirect(route('kosan.detail', $primary->slug));
    }

    public function test_public_contact_uses_the_configured_kosku_whatsapp_number(): void
    {
        config(['services.whatsapp_number' => '6281112223344']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://wa.me/6281112223344', false);
    }

    public function test_public_news_listing_is_removed_and_old_url_redirects_home(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Berita');

        $this->get(route('news.index'))
            ->assertRedirect(route('home'));
    }

    public function test_tenant_dashboard_uses_unique_reference_photos_and_does_not_repeat_after_exhaustion(): void
    {
        $kost = $this->createKost('Kost Utama', 'kost-utama');
        $duplicatePhotoRooms = [];

        foreach (['besar' => 10, 'kecil' => 6] as $type => $count) {
            for ($unit = 1; $unit <= $count; $unit++) {
                $room = ProductKamarKosan::create([
                    'product_kosan_id' => $kost->id,
                    'room' => 'Kamar ' . ucfirst($type) . ' ' . $unit,
                ]);
                if ($type === 'besar' && $unit <= 2) {
                    $duplicatePhotoRooms[] = $room;
                }
                $room->priceKamar()->create([
                    'kategori' => 'bulan',
                    'price' => $type === 'besar' ? 500000 : 400000,
                    'discount' => 0,
                ]);
            }
        }

        foreach ($duplicatePhotoRooms as $room) {
            ProductKamarImageKosan::create([
                'product_kamar_kosan_id' => $room->id,
                'image' => 'kosan/kamar/foto-duplikat.jpg',
            ]);
        }

        $tenant = User::create([
            'name' => 'Penyewa Saya',
            'email' => 'saya@example.com',
            'telp' => '081234567890',
            'password' => 'rahasia123',
            'role' => 'admin',
            'is_tenant' => true,
        ]);

        $response = $this->actingAs($tenant)->get(route('tenant.dashboard'));
        $response->assertOk()
            ->assertSeeText('Kamar Besar 1')
            ->assertSeeText('Kamar Besar 10')
            ->assertSeeText('Kamar Kecil 6')
            ->assertSeeText('Foto kamar belum tersedia')
            ->assertSee('storage/kosan/kamar/foto-duplikat.jpg')
            ->assertSee('relative h-44 overflow-hidden bg-[#e8ecfb]', false);

        preg_match_all(
            '/<img[^>]*src="([^"]+)"[^>]*class="room-unit-image w-full"[^>]*>/',
            $response->getContent(),
            $imageMatches
        );

        $imageSources = $imageMatches[1];
        $this->assertCount(15, $imageSources);
        $this->assertCount(15, array_unique($imageSources));

        foreach (array_merge(
            array_map(fn ($unit) => "images/kamar/besar-{$unit}.jpg", ['01', '02', '03', '04', '05', '06', '08']),
            ['images/kamar/besar-07.webp'],
            array_map(fn ($unit) => "images/kamar/kecil-{$unit}.jpg", ['01', '02', '03', '04', '05']),
            ['images/kamar/kecil-06.webp']
        ) as $imagePath) {
            $response->assertSee($imagePath);
        }
    }

    public function test_homepage_ends_after_kost_information_and_facilities(): void
    {
        $kost = $this->createKost('Kost Utama', 'kost-utama');

        foreach ([
            ['name' => 'Kamar Besar', 'count' => 8, 'price' => 500000],
            ['name' => 'Kamar Kecil', 'count' => 6, 'price' => 400000],
        ] as $roomType) {
            for ($unit = 1; $unit <= $roomType['count']; $unit++) {
                $room = ProductKamarKosan::create([
                    'product_kosan_id' => $kost->id,
                    'room' => $roomType['name'] . ' ' . $unit,
                ]);
                $room->priceKamar()->create([
                    'kategori' => 'bulan',
                    'price' => $roomType['price'],
                    'discount' => 0,
                ]);
            }
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('8 dari 8 kamar tersedia')
            ->assertSeeText('6 dari 6 kamar tersedia')
            ->assertSeeText('Fasilitas kost')
            ->assertDontSeeText('Kamar yang tersedia')
            ->assertDontSeeText('Kamar Besar 8')
            ->assertDontSeeText('Bacaan terbaru');
    }

    public function test_guest_must_sign_in_before_opening_a_booking_form(): void
    {
        $kost = $this->createKost('Kost Utama', 'kost-utama');
        $room = ProductKamarKosan::create([
            'product_kosan_id' => $kost->id,
            'room' => 'Kamar A',
        ]);

        $this->get(route('form.booking.kamar', $room->id))
            ->assertRedirect(route('login'));

        $this->post(route('tamu.booking', $room->id))
            ->assertRedirect(route('login'));
    }

    public function test_super_admin_cannot_add_a_second_kost(): void
    {
        $this->createKost('Kost Utama', 'kost-utama');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)
            ->post(route('admin.product.kosan.insert'), ['title' => 'Kost Kedua'])
            ->assertSessionHas('failed');

        $this->assertDatabaseCount('product_kosans', 1);
    }

    public function test_tenant_can_register_and_cannot_access_admin_pages(): void
    {
        config(['services.turnstile.enabled' => false]);
        $this->get(route('tenant.login'))->assertRedirect(route('login'));
        $this->get(route('tenant.dashboard'))->assertRedirect(route('login'));
        $this->get(route('tenant.register'))->assertOk()->assertSeeText('Buat akun KosKu');
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('KosKu')
            ->assertSeeText('Masuk untuk mengelola kost atau melihat akun dan pemesanan Anda.')
            ->assertSeeText('Belum punya akun penyewa?')
            ->assertSee(route('login.post'), false)
            ->assertDontSeeText('Portal Masuk Pengelola Kost');

        $this->post(route('tenant.register.post'), [
            'name' => 'Penyewa Baru',
            'telp' => '081234567890',
            'email' => 'penyewa@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms' => '1',
        ])->assertRedirect(route('tenant.dashboard'));

        $tenant = User::where('email', 'penyewa@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($tenant);
        $this->assertTrue($tenant->isTenant());

        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_turnstile_token_is_required_for_login_and_registration_when_enabled(): void
    {
        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);

        $admin = User::factory()->create([
            'role' => 'super_admin',
            'password' => 'password',
        ]);

        $this->post(route('login.post'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertSessionHasErrors(['cf-turnstile-response']);

        $this->post(route('tenant.register.post'), [
            'name' => 'Penyewa Baru',
            'telp' => '081234567890',
            'email' => 'penyewa-turnstile@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms' => '1',
        ])->assertSessionHasErrors(['cf-turnstile-response']);

        $this->assertDatabaseMissing('users', ['email' => 'penyewa-turnstile@example.com']);
    }

    public function test_login_and_registration_remain_available_when_turnstile_is_unconfigured(): void
    {
        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
        ]);
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'password' => 'password',
        ]);

        $this->post(route('login.post'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('logout'));

        $this->post(route('tenant.register.post'), [
            'name' => 'Penyewa Baru',
            'telp' => '081234567890',
            'email' => 'penyewa-tanpa-turnstile@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms' => '1',
        ])->assertRedirect(route('tenant.dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'penyewa-tanpa-turnstile@example.com']);
    }

    public function test_shared_login_routes_admin_and_tenant_to_their_role_destinations(): void
    {
        config(['services.turnstile.enabled' => false]);
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_tenant' => false,
            'password' => 'password',
        ]);
        $tenant = User::factory()->create([
            'role' => 'admin',
            'is_tenant' => true,
            'password' => 'password',
        ]);

        $this->post(route('login.post'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post(route('login.post'), [
            'email' => $tenant->email,
            'password' => 'password',
        ])->assertRedirect(route('tenant.dashboard'));

        $this->assertAuthenticatedAs($tenant);
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_login_keeps_intended_redirects_within_the_authenticated_role(): void
    {
        config(['services.turnstile.enabled' => false]);
        $kost = $this->createKost('Kost Utama', 'kost-utama');
        $room = ProductKamarKosan::create([
            'product_kosan_id' => $kost->id,
            'room' => 'Kamar A',
        ]);
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_tenant' => false,
            'password' => 'password',
        ]);
        $tenant = User::factory()->create([
            'role' => 'admin',
            'is_tenant' => true,
            'password' => 'password',
        ]);

        $this->withSession(['url.intended' => route('admin.dashboard')])
            ->post(route('login.post'), [
                'email' => $tenant->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('tenant.dashboard'));

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->withSession(['url.intended' => route('tenant.dashboard')])
            ->post(route('login.post'), [
                'email' => $admin->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->post(route('logout'));

        $this->withSession(['url.intended' => 'https://other.example/akun'])
            ->post(route('login.post'), [
                'email' => $tenant->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('tenant.dashboard'));

        $this->post(route('logout'));

        $this->get(route('form.booking.kamar', $room->id))
            ->assertRedirect(route('login'));

        $this->post(route('login.post'), [
            'email' => $tenant->email,
            'password' => 'password',
        ])->assertRedirect(route('form.booking.kamar', $room->id));
    }

    public function test_tenant_dashboard_shows_only_the_authenticated_tenants_bookings(): void
    {
        $kost = $this->createKost('Kost Utama', 'kost-utama');
        $room = ProductKamarKosan::create([
            'product_kosan_id' => $kost->id,
            'room' => 'Kamar A',
        ]);
        $tenant = User::create([
            'name' => 'Penyewa Saya',
            'email' => 'saya@example.com',
            'telp' => '081234567890',
            'password' => 'rahasia123',
            'role' => 'admin',
            'is_tenant' => true,
        ]);
        $otherTenant = User::create([
            'name' => 'Penyewa Lain',
            'email' => 'lain@example.com',
            'telp' => '081234567891',
            'password' => 'rahasia123',
            'role' => 'admin',
            'is_tenant' => true,
        ]);

        Tamu::create([
            'product_kamar_kosan_id' => $room->id,
            'user_id' => $tenant->id,
            'name' => $tenant->name,
            'telp' => $tenant->telp,
            'email' => $tenant->email,
            'start_time' => '14:00',
            'start_date' => '2026-12-01',
            'end_date' => '2027-01-01',
            'payment_method' => 'cod',
            'total_price' => 500000,
            'status' => 'pending',
        ]);
        Tamu::create([
            'product_kamar_kosan_id' => $room->id,
            'user_id' => $otherTenant->id,
            'name' => $otherTenant->name,
            'telp' => $otherTenant->telp,
            'email' => $otherTenant->email,
            'start_time' => '14:00',
            'start_date' => '2026-12-01',
            'end_date' => '2027-01-01',
            'payment_method' => 'cod',
            'total_price' => 500000,
            'status' => 'approved',
        ]);

        $this->actingAs($tenant)
            ->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertSeeText('Informasi akun')
            ->assertSeeText('Pemesanan saya')
            ->assertSeeText('Penyewa Saya')
            ->assertSeeText('Menunggu verifikasi')
            ->assertSeeText('Kamar A')
            ->assertSee(route('booking.download.invoice', Tamu::where('user_id', $tenant->id)->value('access_token')), false)
            ->assertDontSeeText('Penyewa Lain');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)
            ->get(route('tenant.dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_room_booking_is_started_from_the_tenant_dashboard_not_the_homepage(): void
    {
        $kost = $this->createKost('Kost Utama', 'kost-utama');
        $room = ProductKamarKosan::create([
            'product_kosan_id' => $kost->id,
            'room' => 'Kamar Tersedia',
        ]);
        $room->priceKamar()->create([
            'kategori' => 'bulan',
            'price' => 500000,
            'discount' => 0,
        ]);
        $tenant = User::create([
            'name' => 'Penyewa Saya',
            'email' => 'saya@example.com',
            'telp' => '081234567890',
            'password' => 'rahasia123',
            'role' => 'admin',
            'is_tenant' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Pemesanan dilakukan dari akun penyewa setelah Anda mendaftar atau masuk.')
            ->assertDontSeeText('Kamar Tersedia')
            ->assertDontSee(route('form.booking.kamar', $room->id), false);

        $this->actingAs($tenant)
            ->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertSeeText('Pilih kamar')
            ->assertSeeText('Kamar Tersedia')
            ->assertSee(route('form.booking.kamar', $room->id), false);
    }

    public function test_signed_in_tenant_sees_account_data_on_booking_form(): void
    {
        $kost = $this->createKost('Kost Utama', 'kost-utama');
        $room = ProductKamarKosan::create([
            'product_kosan_id' => $kost->id,
            'room' => 'Kamar A',
        ]);
        $room->priceKamar()->create([
            'kategori' => 'bulan',
            'price' => 1200000,
            'discount' => 0,
        ]);
        $room->priceKamar()->create([
            'kategori' => '6bulan',
            'price' => 6000000,
            'discount' => 0,
        ]);
        $room->priceKamar()->create([
            'kategori' => 'tahun',
            'price' => 12000000,
            'discount' => 0,
        ]);
        $tenant = User::create([
            'name' => 'Penyewa Terdaftar',
            'email' => 'penyewa@example.com',
            'telp' => '081234567890',
            'password' => 'rahasia123',
            'role' => 'admin',
            'is_tenant' => true,
        ]);

        $this->actingAs($tenant)
            ->get(route('form.booking.kamar', $room->id))
            ->assertOk()
            ->assertSeeText('Data kontak dari akun Anda')
            ->assertSeeText('Penyewa Terdaftar')
            ->assertSeeText('081234567890')
            ->assertSeeText('penyewa@example.com')
            ->assertSee('id="booking-contact-name"', false)
            ->assertSee('data-booking-step="0"', false)
            ->assertSee('data-booking-step="1"', false)
            ->assertSee('data-booking-step="2"', false)
            ->assertDontSee('id="input-nama"', false)
            ->assertSee('<select id="durasi-bulan" name="bulan" aria-hidden="true" tabindex="-1" hidden', false)
            ->assertSee('value="1"', false)
            ->assertSee('value="6"', false)
            ->assertSee('value="12"', false)
            ->assertSeeText('Catatan untuk pemilik');
    }

    private function createKost(string $title, string $slug): ProductKosan
    {
        return ProductKosan::create([
            'title' => $title,
            'slug' => $slug,
            'description' => 'Kost nyaman',
            'fasilitas' => 'WiFi',
            'wilayah' => 'Depok',
        ]);
    }
}
