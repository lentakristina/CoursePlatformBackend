<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $vouchers = [
            [
                'code'         => 'BELAJAR50',
                'description'  => 'Diskon 50% untuk semua kursus',
                'type'         => 'percent',
                'value'        => 50,
                'min_purchase' => 100000,
                'max_discount' => 300000,
                'quota'        => 100,
                'used'         => 0,
                'is_active'    => true,
                'start_date'   => now(),
                'end_date'     => now()->addMonths(3),
            ],
            [
                'code'         => 'HEMAT100',
                'description'  => 'Potongan Rp 100.000 minimum Rp 200.000',
                'type'         => 'fixed',
                'value'        => 100000,
                'min_purchase' => 200000,
                'max_discount' => null,
                'quota'        => 50,
                'used'         => 0,
                'is_active'    => true,
                'start_date'   => now(),
                'end_date'     => now()->addMonths(2),
            ],
            [
                'code'         => 'NEWUSER',
                'description'  => 'Diskon 20% khusus pengguna baru',
                'type'         => 'percent',
                'value'        => 20,
                'min_purchase' => 0,
                'max_discount' => 100000,
                'quota'        => 500,
                'used'         => 0,
                'is_active'    => true,
                'start_date'   => now(),
                'end_date'     => now()->addYear(),
            ],
            [
                'code'         => 'FREE100',
                'description'  => 'Gratis 100% untuk testing',
                'type'         => 'percent',
                'value'        => 100,
                'min_purchase' => 0,
                'max_discount' => null,
                'quota'        => 999,
                'used'         => 0,
                'is_active'    => true,
                'start_date'   => now(),
                'end_date'     => now()->addYears(2),
            ],
        ];

        foreach ($vouchers as $voucher) {
            Voucher::firstOrCreate(['code' => $voucher['code']], $voucher);
        }

        $this->command->info('✅ Vouchers seeded: ' . Voucher::count() . ' vouchers');
    }
}