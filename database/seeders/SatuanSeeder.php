<?php

namespace Database\Seeders;

use App\Models\Satuan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SatuanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $satuans = [
            ['nama' => 'Persentase'],
            ['nama' => 'Dokumen'],
            ['nama' => 'Orang'],
            ['nama' => 'Laporan'],
            ['nama' => 'Orang/Bulan'],
            ['nama' => 'Paket'],
            ['nama' => 'Unit'],
        ];

        foreach ($satuans as $satuan) {
            Satuan::firstOrCreate(['nama' => $satuan['nama']]);
        }
    }
}
