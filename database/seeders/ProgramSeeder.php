<?php

namespace Database\Seeders;

use App\Models\Program;
use App\Models\Bidang;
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

        // Get all bidangs or use default
        $bidangs = Bidang::get();
        $defaultBidang = $bidangs->first() ?? Bidang::create(['nama' => 'Default']);

        foreach ($programs as $program) {
            $prog = Program::firstOrCreate(['kode' => $program['kode']], $program);
            
            // Associate program with all bidangs if not already associated
            if ($prog->bidangs()->count() === 0) {
                // For now, attach to all bidangs
                foreach ($bidangs as $bidang) {
                    $prog->bidangs()->attach($bidang->id);
                }
            }
        }
    }
}
