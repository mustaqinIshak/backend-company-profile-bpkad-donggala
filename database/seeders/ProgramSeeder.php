<?php

namespace Database\Seeders;

use App\Models\Program;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProgramSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $programs = [
            ['kode' => '5.02.01', 'nama' => 'Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota'],
            ['kode' => '5.02.02', 'nama' => 'Program Pengelolaan Keuangan Daerah'],
            ['kode' => '5.02.03', 'nama' => 'Program Pengelolaan Barang Milik Daerah'],
        ];

        foreach ($programs as $program) {
            Program::firstOrCreate(['kode' => $program['kode']], $program);
        }
    }
}
