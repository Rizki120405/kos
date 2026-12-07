<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultMethods = [
            [
                'code'           => 'cash',
                'name'           => 'Bayar di Tempat (COD / Tunai)',
                'type'           => 'cash',
                'bank_code'      => 'COD',
                'account_number' => null,
                'account_holder' => null,
                'qr_image'       => null,
                'instructions'   => 'Pembayaran dilakukan secara langsung kepada pengelola kos saat serah terima kunci di lokasi. Pastikan nomor kontak aktif untuk konfirmasi.',
                'is_active'      => true,
                'sort_order'     => 5,
            ],
        ];

        foreach ($defaultMethods as $method) {
            PaymentMethod::firstOrCreate(
                ['code' => $method['code']],
                $method
            );
        }

        PaymentMethod::where('type', 'bank')
            ->where('account_holder', 'PT Sinar Citra Lestari')
            ->whereIn('account_number', ['1234567890', '0987654321', '1111111111'])
            ->update(['is_active' => false]);

        PaymentMethod::where('code', 'qris')
            ->where('type', 'qris')
            ->where('account_holder', 'Sinar Citra Lestari')
            ->whereNull('qr_image')
            ->update(['is_active' => false]);
    }
}
