<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\ProductKamarKosan;
use App\Models\ProductKosan;
use App\Models\User;
use Database\Seeders\PaymentMethodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentMethodManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $branchAdmin;
    protected User $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.turnstile.enabled' => false]);
        Storage::fake('public');
        Storage::fake('local');

        $this->superAdmin = User::create([
            'name'     => 'Super Administrator',
            'email'    => 'superadmin@example.com',
            'password' => bcrypt('password123'),
            'role'     => 'super_admin',
        ]);

        $this->branchAdmin = User::create([
            'name'     => 'Branch Admin',
            'email'    => 'branchadmin@example.com',
            'password' => bcrypt('password123'),
            'role'     => 'admin',
        ]);

        $this->tenant = User::create([
            'name'      => 'Doni Permana',
            'email'     => 'doni@example.com',
            'telp'      => '081299887766',
            'password'  => bcrypt('password123'),
            'role'      => 'admin',
            'is_tenant' => true,
        ]);
    }

    public function test_super_admin_can_view_payment_methods_page(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.payment-methods.index'));

        $response->assertStatus(200);
        $response->assertSee('Metode Pembayaran');
    }

    public function test_payment_seeder_uses_only_cash_until_online_details_are_configured(): void
    {
        PaymentMethod::create([
            'code' => 'bca',
            'name' => 'Sample BCA',
            'type' => 'bank',
            'account_number' => '1234567890',
            'account_holder' => 'PT Sinar Citra Lestari',
            'is_active' => true,
        ]);
        PaymentMethod::create([
            'code' => 'qris',
            'name' => 'Sample QRIS',
            'type' => 'qris',
            'account_holder' => 'Sinar Citra Lestari',
            'is_active' => true,
        ]);

        $this->seed(PaymentMethodSeeder::class);

        $this->assertDatabaseCount('payment_methods', 3);
        $this->assertDatabaseHas('payment_methods', [
            'code' => 'cash',
            'type' => 'cash',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('payment_methods', ['code' => 'bca', 'is_active' => false]);
        $this->assertDatabaseHas('payment_methods', ['code' => 'qris', 'is_active' => false]);
    }

    public function test_branch_admin_is_forbidden_from_payment_methods(): void
    {
        $response = $this->actingAs($this->branchAdmin)
            ->get(route('admin.payment-methods.index'));

        $response->assertStatus(403);
    }

    public function test_super_admin_can_create_new_bank_payment_method(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name'           => 'Bank Rakyat Indonesia (BRI)',
                'type'           => 'bank',
                'bank_code'      => 'BRI',
                'code'           => 'bri',
                'account_number' => '012345678910',
                'account_holder' => 'PT Sinar Citra Lestari',
                'instructions'   => 'Transfer tepat sesuai nominal tagihan ke rekening BRI.',
                'is_active'      => 1,
                'sort_order'     => 1,
            ]);

        $response->assertRedirect(route('admin.payment-methods.index'));
        $this->assertDatabaseHas('payment_methods', [
            'code'           => 'bri',
            'name'           => 'Bank Rakyat Indonesia (BRI)',
            'account_number' => '012345678910',
            'is_active'      => 1,
        ]);
    }

    public function test_super_admin_can_upload_qris_image(): void
    {
        $qrisImage = UploadedFile::fake()->createWithContent('qris_official.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jbe8AAAAASUVORK5CYII='));

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name'           => 'QRIS Dinamis Semua Bank',
                'type'           => 'qris',
                'bank_code'      => 'QRIS',
                'code'           => 'qris_dinamis',
                'account_holder' => 'Sinar Citra Lestari',
                'qr_image'       => $qrisImage,
                'is_active'      => 1,
            ]);

        $response->assertRedirect(route('admin.payment-methods.index'));

        $pm = PaymentMethod::where('code', 'qris_dinamis')->first();
        $this->assertNotNull($pm);
        $this->assertNotNull($pm->qr_image);
        Storage::disk('public')->assertExists($pm->qr_image);
    }

    public function test_qris_requires_a_real_image_before_it_can_be_enabled(): void
    {
        $cash = PaymentMethod::create([
            'name'      => 'Tunai',
            'code'      => 'cash',
            'type'      => 'cash',
            'is_active' => true,
        ]);
        $qris = PaymentMethod::create([
            'name'      => 'QRIS tanpa gambar',
            'code'      => 'qris_missing',
            'type'      => 'qris',
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->patch(route('admin.payment-methods.toggle', $qris->id));

        $response->assertSessionHas('failed');
        $this->assertFalse($qris->fresh()->is_active);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name'      => 'QRIS baru tanpa gambar',
                'type'      => 'qris',
                'code'      => 'qris_missing_upload',
                'is_active' => 1,
            ]);

        $response->assertSessionHasErrors('qr_image');
        $this->assertDatabaseMissing('payment_methods', ['code' => 'qris_missing_upload']);
        $this->assertTrue($cash->fresh()->is_active);
    }

    public function test_booking_form_shows_the_configured_qris_and_bank_details_without_fake_qr_codes(): void
    {
        $qrPath = 'payments/qris/qris-kosku.png';
        Storage::disk('public')->put($qrPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jbe8AAAAASUVORK5CYII='));

        PaymentMethod::create([
            'name'       => 'QRIS KosKu',
            'code'       => 'qris',
            'type'       => 'qris',
            'qr_image'   => $qrPath,
            'is_active'  => true,
            'sort_order' => 1,
        ]);
        PaymentMethod::create([
            'name'           => 'BCA',
            'code'           => 'bca',
            'type'           => 'bank',
            'account_number' => '7870995665',
            'account_holder' => 'Hidarwati',
            'is_active'      => true,
            'sort_order'     => 2,
        ]);

        $kosan = ProductKosan::create([
            'title'        => 'KosKu',
            'slug'         => 'kosku',
            'wilayah'      => 'Jakarta',
            'description'  => 'Kost',
            'gmaps'        => 'https://maps.google.com',
            'total_kamar'  => 1,
            'kamar_kosong' => 1,
        ]);
        $kamar = ProductKamarKosan::create([
            'product_kosan_id' => $kosan->id,
            'room'             => '101',
            'floor'            => 1,
            'status'           => 'kosong',
        ]);
        $kamar->priceKamar()->create([
            'kategori' => 'bulan',
            'price'    => 1500000,
            'discount' => 0,
        ]);

        $response = $this->actingAs($this->tenant)
            ->get(route('form.booking.kamar', $kamar->id));

        $response->assertOk()
            ->assertSee('QRIS KosKu')
            ->assertSee('7870995665')
            ->assertSee('Hidarwati')
            ->assertSee('storage/payments/qris/qris-kosku.png')
            ->assertDontSee('api.qrserver.com')
            ->assertDontSee('QRIS Resmi Terverifikasi');
    }

    public function test_cannot_deactivate_or_delete_the_only_active_method(): void
    {
        // Hanya ada 1 metode aktif
        $method = PaymentMethod::create([
            'name'      => 'Cash Tunai',
            'code'      => 'cash',
            'type'      => 'cash',
            'is_active' => true,
        ]);

        // Coba toggle off
        $responseToggle = $this->actingAs($this->superAdmin)
            ->patch(route('admin.payment-methods.toggle', $method->id));

        $responseToggle->assertSessionHas('failed');
        $this->assertTrue($method->fresh()->is_active);

        // Coba delete
        $responseDelete = $this->actingAs($this->superAdmin)
            ->delete(route('admin.payment-methods.destroy', $method->id));

        $responseDelete->assertSessionHas('failed');
        $this->assertDatabaseHas('payment_methods', ['id' => $method->id]);
    }

    public function test_customer_can_book_with_newly_added_active_method(): void
    {
        $pmBri = PaymentMethod::create([
            'name'           => 'Bank BRI',
            'code'           => 'bri',
            'type'           => 'bank',
            'account_number' => '999888777',
            'account_holder' => 'PT SCL',
            'is_active'      => true,
        ]);

        $kosan = ProductKosan::create([
            'title'        => 'Kosan Diamond',
            'slug'         => 'kosan-diamond',
            'wilayah'      => 'Jakarta Selatan',
            'description'  => 'Kos nyaman',
            'gmaps'        => 'https://maps.google.com',
            'total_kamar'  => 5,
            'kamar_kosong' => 5,
        ]);

        $kamar = ProductKamarKosan::create([
            'product_kosan_id' => $kosan->id,
            'room'             => 'Room 101',
            'floor'            => 1,
            'status'           => 'kosong',
        ]);

        $kamar->priceKamar()->create([
            'kategori' => 'bulan',
            'price'    => 1500000,
            'discount' => 0,
        ]);

        $proofFile = UploadedFile::fake()->createWithContent('struk_bri.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jbe8AAAAASUVORK5CYII='));

        $response = $this->actingAs($this->tenant)->post(route('tamu.booking', $kamar->id), [
            'start_date'        => now()->addDays(2)->format('Y-m-d'),
            'start_time'        => '11:00',
            'bulan'             => 1,
            'payment_method'    => 'bri', // Menggunakan metode baru yang dibuat admin
            'proof_of_transfer' => $proofFile,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tamus', [
            'email'          => 'doni@example.com',
            'payment_method' => 'bri',
            'status'         => 'pending',
        ]);
    }
}
