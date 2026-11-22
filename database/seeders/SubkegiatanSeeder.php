<?php

namespace Database\Seeders;

use App\Models\Subkegiatan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubkegiatanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subkegiatans = [
            ['kode' => '5.02.01.2.01.0001', 'nama' => 'Penyusunan Dokumen Perencanaan Perangkat Daerah'],
            ['kode' => '5.02.01.2.01.0002', 'nama' => 'Koordinasi dan Penyusunan Dokumen RKA-SKPD'],
            ['kode' => '5.02.01.2.01.0003', 'nama' => 'Koordinasi dan Penyusunan Dokumen Perubahan RKA-SKPD'],
            ['kode' => '5.02.01.2.01.0005', 'nama' => 'Koordinasi dan Penyusunan Perubahan DPA SKPD'],
            ['kode' => '5.02.01.2.01.0006', 'nama' => 'Koordinasi dan Penyusunan Laporan Capaian Kinerja dan Ikhtisar Realisasi Kinerja SKPD'],
            ['kode' => '5.02.01.2.01.0007', 'nama' => 'Evaluasi Kinerja Perangkat Daerah'],
            ['kode' => '5.02.01.2.02.0001', 'nama' => 'Penyediaan Gaji dan Tunjangan ASN'],
            ['kode' => '5.02.01.2.02.0002', 'nama' => 'Penyediaan Administrasi Pelaksanaan Tugas ASN'],
            ['kode' => '5.02.01.2.02.0003', 'nama' => 'Pelaksanaan Penatausahaan dan Pengujian/Verifikasi Keuangan SKPD'],
            ['kode' => '5.02.01.2.03.0002', 'nama' => 'Pengamanan Barang Milik Daerah SKPD'],
            ['kode' => '5.02.01.2.05.0004', 'nama' => 'Koordinasi dan Pelaksanaan Sistem Informasi Kepegawaian'],
            ['kode' => '5.02.01.2.06.0001', 'nama' => 'Penyediaan Komponen Instalasi Listrik/Penerangan Bangunan Kantor'],
            ['kode' => '5.02.01.2.06.0005', 'nama' => 'Penyediaan Barang Cetakan dan Penggandaan'],
            ['kode' => '5.02.01.2.06.0009', 'nama' => 'Penyelenggaraan Rapat Koordinasi dan Konsultasi SKPD'],
            ['kode' => '5.02.01.2.06.0011', 'nama' => 'Dukungan Pelaksanaan Sistem Pemerintahan Berbasis Elektronik pada SKPD'],
            ['kode' => '5.02.01.2.07.0006', 'nama' => 'Pengadaan Peralatan dan Mesin Lainnya'],
            ['kode' => '5.02.01.2.08.0002', 'nama' => 'Penyediaan Jasa Komunikasi, Sumber Daya Air dan Listrik'],
            ['kode' => '5.02.01.2.08.0004', 'nama' => 'Penyediaan Jasa Pelayanan Umum Kantor'],
            ['kode' => '5.02.01.2.09.0001', 'nama' => 'Penyediaan Jasa Pemeliharaan, Biaya Pemeliharaan, dan Pajak Kendaraan Perorangan Dinas atau Kendaraan Dinas Jabatan'],
            ['kode' => '5.02.01.2.09.0002', 'nama' => 'Penyediaan Jasa Pemeliharaan, Biaya Pemeliharaan, Pajak dan Perizinan Kendaraan Dinas Operasional atau Lapangan'],
            ['kode' => '5.02.01.2.09.0006', 'nama' => 'Pemeliharaan Peralatan dan Mesin Lainnya'],
            ['kode' => '5.02.01.2.09.0009', 'nama' => 'Pemeliharaan/Rehabilitasi Gedung Kantor dan Bangunan Lainnya'],
            ['kode' => '5.02.02.2.01.0001', 'nama' => 'Koordinasi dan Penyusunan KUA dan PPAS'],
            ['kode' => '5.02.02.2.01.0002', 'nama' => 'Koordinasi dan Penyusunan Perubahan KUA dan Perubahan PPAS'],
            ['kode' => '5.02.02.2.01.0003', 'nama' => 'Koordinasi, Penyusunan dan Verifikasi RKA- SKPD'],
            ['kode' => '5.02.02.2.01.0004', 'nama' => 'Koordinasi, Penyusunan dan Verifikasi Perubahan RKA-SKPD'],
            ['kode' => '5.02.02.2.01.0005', 'nama' => 'Koordinasi, Penyusunan dan Verifikasi DPA- SKPD'],
            ['kode' => '5.02.02.2.01.0006', 'nama' => 'Koordinasi, Penyusunan dan Verifikasi Perubahan DPA-SKPD'],
            ['kode' => '5.02.02.2.01.0007', 'nama' => 'Koordinasi dan Penyusunan Peraturan Daerah tentang APBD dan Peraturan Kepala Daerah tentang Penjabaran APBD'],
            ['kode' => '5.02.02.2.01.0008', 'nama' => 'Koordinasi dan Penyusunan Peraturan Daerah tentang Perubahan APBD dan Peraturan Kepala Daerah tentang Penjabaran Perubahan APBD'],
            ['kode' => '5.02.02.2.01.0009', 'nama' => 'Koordinasi dan Penyusunan Regulasi serta Kebijakan Bidang Anggaran'],
            ['kode' => '5.02.02.2.01.0013', 'nama' => 'Pembinaan Perencanaan Penganggaran Daerah Pemerintah Kabupaten/Kota'],
            ['kode' => '5.02.02.2.02.0001', 'nama' => 'Koordinasi dan Pengelolaan Kas Daerah'],
            ['kode' => '5.02.02.2.02.0002', 'nama' => 'Pengelolaan Sisa Lebih Perhitungan Anggaran Tahun Sebelumnya'],
            ['kode' => '5.02.02.2.02.0003', 'nama' => 'Penyiapan, Pelaksanaan Pengendalian dan Penerbitan Anggaran Kas dan SPD'],
            ['kode' => '5.02.02.2.02.0004', 'nama' => 'Penatausahaan Pembiayaan Daerah'],
            ['kode' => '5.02.02.2.02.0005', 'nama' => 'Koordinasi, Fasilitasi, Asistensi, Sinkronisasi, Supervisi, Monitoring dan Evaluasi Pengelolaan Dana Perimbangan dan Dana Transfer Lainnya'],
            ['kode' => '5.02.02.2.02.0006', 'nama' => 'Koordinasi, Pelaksanaan Kerja Sama dan Pemantauan Transaksi Non Tunai dengan Lembaga Keuangan Bank dan Lembaga Keuangan Bukan Bank'],
            ['kode' => '5.02.02.2.02.0007', 'nama' => 'Koordinasi dan Penyusunan Laporan Realisasi Penerimaan dan Pengeluaran Kas Daerah, Laporan Aliran Kas, dan Pelaksanaan Pemungutan/ Pemotongan dan Penyetoran Perhitungan Fihak Ketiga (PFK)'],
            ['kode' => '5.02.02.2.02.0008', 'nama' => 'Koordinasi Pelaksanaan Piutang dan Utang Daerah yang Timbul Akibat Pengelolaan Pelaksanaan Kas, Analisis Pembiayaan dan Penempatan Uang Daerah sebagai Optimalisasi Kas '],
            ['kode' => '5.02.02.2.02.0009', 'nama' => 'Rekonsiliasi Data Penerimaan dan Pengeluaran Kas serta Pemungutan dan Pemotongan atas SP2D dengan Instansi Terkait'],
            ['kode' => '5.02.02.2.02.0010', 'nama' => 'Penyusunan Petunjuk Teknis Administrasi Keuangan yang Berkaitan dengan Penerimaan dan Pengeluaran Kas serta Penatausahaan dan Pertanggungjawaban Sub Kegiatan'],
            ['kode' => '5.02.02.2.02.0011', 'nama' => 'Pembinaan Penatausahaan Keuangan Pemerintah Kabupaten/Kota'],
            ['kode' => '5.02.02.2.03.0002', 'nama' => 'Rekonsiliasi dan Verifikasi Aset, Kewajiban, Ekuitas, Pendapatan, Belanja, Pembiayaan, Pendapatan-LO dan Beban'],
            ['kode' => '5.02.02.2.03.0004', 'nama' => 'Konsolidasi Laporan Keuangan SKPD, BLUD dan Laporan Keuangan Pemerintah Daerah'],
            ['kode' => '5.02.02.2.03.0005', 'nama' => 'Koordinasi dan Penyusunan Rancangan Peraturan Daerah tentang Pertanggungjawaban Pelaksanaan APBD Kabupaten/Kota dan Rancangan Peraturan Kepala Daerah tentang Penjabaran Pertanggungjawaban Pelaksanaan APBD Kabupaten/Kota'],
            ['kode' => '5.02.02.2.03.0007', 'nama' => 'Koordinasi, Sinkronisasi, dan Penyelesaian Tuntutan Perbendaharaan dan Tuntutan Kerugian Daerah'],
            ['kode' => '5.02.02.2.03.0011', 'nama' => 'Pembinaan Akuntansi, Pelaporan dan Pertanggungjawaban Pemerintah Kabupaten/Kota'],
            ['kode' => '5.02.02.2.04.0008', 'nama' => 'Analisis Perencanaan dan Penyaluran Bantuan Keuangan'],
            ['kode' => '5.02.02.2.04.0009', 'nama' => 'Pengelolaan Dana Darurat dan Mendesak'],
            ['kode' => '5.02.02.2.04.0010', 'nama' => 'Pengelolaan Dana bagi Hasil Kabupaten/Kota'],
            ['kode' => '5.02.02.2.05.0001', 'nama' => 'Inventarisasi dan Analisis Data Bidang Keuangan Daerah'],
            ['kode' => '5.02.02.2.05.0003', 'nama' => 'Pembinaan Sistem Informasi Pemerintah Daerah Bidang Keuangan Daerah Pemerintah Kabupaten/Kota'],
            ['kode' => '5.02.03.2.01.0001', 'nama' => 'Penyusunan Standar Harga'],
            ['kode' => '5.02.03.2.01.0005', 'nama' => 'Penatausahaan Barang Milik Daerah'],
            ['kode' => '5.02.03.2.01.0006', 'nama' => 'Inventarisasi Barang Milik Daerah'],
            ['kode' => '5.02.03.2.01.0007', 'nama' => 'Pengamanan Barang Milik Daerah'],
        ];

        foreach ($subkegiatans as $subkegiatan) {
            Subkegiatan::firstOrCreate(['kode' => $subkegiatan['kode']], $subkegiatan);
        }
    }
}
