<?php

namespace Database\Seeders;

use App\Models\Kegiatan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class KegiatanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kegiatans = [
            ['kode' => '5.02.01.2.01', 'nama' => 'Perencanaan, Penganggaran, dan Evaluasi Kinerja Perangkat Daerah'],
            ['kode' => '5.02.01.2.02', 'nama' => 'Administrasi Keuangan Perangkat Daerah'],
            ['kode' => '5.02.01.2.03', 'nama' => 'Administrasi Barang Milik Daerah pada Perangkat Daerah'],
            ['kode' => '5.02.01.2.05', 'nama' => 'Administrasi Kepegawaian Perangkat Daerah'],
            ['kode' => '5.02.01.2.06', 'nama' => 'Administrasi Umum Perangkat Daerah'],
            ['kode' => '5.02.01.2.07', 'nama' => 'Pengadaan Barang Milik Daerah Penunjang Urusan Pemerintah Daerah'],
            ['kode' => '5.02.01.2.08', 'nama' => 'Penyediaan Jasa Penunjang Urusan Pemerintahan Daerah'],
            ['kode' => '5.02.01.2.09', 'nama' => 'Pemeliharaan Barang Milik Daerah Penunjang Urusan Pemerintahan Daerah'],
            ['kode' => '5.02.02.2.01', 'nama' => 'Koordinasi dan Penyusunan Rencana Anggaran Daerah'],
            ['kode' => '5.02.02.2.02', 'nama' => 'Koordinasi dan Pengelolaan Perbendaharaan Daerah'],
            ['kode' => '5.02.02.2.03', 'nama' => 'Koordinasi dan Pelaksanaan Akuntansi dan Pelaporan Keuangan Daerah'],
            ['kode' => '5.02.02.2.04', 'nama' => 'Penunjang Urusan Kewenangan Pengelolaan Keuangan Daerah'],
            ['kode' => '5.02.02.2.05', 'nama' => 'Pengelolaan Data dan Implementasi Sistem Informasi Pemerintah Daerah Lingkup Keuangan Daerah'],
            ['kode' => '5.02.03.2.01', 'nama' => 'Pengelolaan Barang Milik Daerah'],
        ];

        foreach ($kegiatans as $kegiatan) {
            Kegiatan::firstOrCreate(['kode' => $kegiatan['kode']], $kegiatan);
        }
    }
}
