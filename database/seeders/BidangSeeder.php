<?php

namespace Database\Seeders;

use App\Models\Bidang;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BidangSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $bidangs = [
            ['nama' => 'Sekretariat'],
            ['nama' => 'Aset'],
            ['nama' => 'Perbendaharaan'],
            ['nama' => 'Akuntansi'],
            ['nama' => 'Anggaran'],
        ];

        foreach ($bidangs as $bidang) {
            Bidang::firstOrCreate(['nama' => $bidang['nama']]);
        }
    }
}
