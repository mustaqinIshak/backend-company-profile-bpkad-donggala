<?php

namespace Database\Seeders;

use App\Models\Indikator;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class IndikatorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $indikators = [
            ['nama' => 'Jumlah Peserta'],
            ['nama' => 'Tingkat Kepuasan'],
            ['nama' => 'Efektivitas Program'],
            ['nama' => 'Persentase Kehadiran'],
            ['nama' => 'Jumlah Lulusan'],
            ['nama' => 'Rating Kepuasan Peserta'],
            ['nama' => 'Persentase Jumlah Dokumen Administrasi Kepegawaian Perangkat Daerah'],
            ['nama' => 'Jumlah Dokumen Hasil Koordinasi dan Pelaksanaaan Sistem Informasi Kepegawaian'],
            ['nama' => 'Persentase Jumlah Dokumen Administrasi Umum Perangkat Daerah'],
            ['nama' => 'Jumlah Paket Komponen Instalasi Listrik/Penerangan Bangunan Kantor yang Disediakan'],
            ['nama' => 'Jumlah Paket Barang Cetakan dan Penggandaan yang Disediakan'],
            ['nama' => 'Jumlah Laporan Penyelenggaraan Rapat Koordinasi dan Konsultasi SKPD'],
            ['nama' => 'Jumlah Dokumen Dukungan Pelaksanaan Sistem Pemerintahan Berbasis Elektronik pada SKPD'],
            ['nama' => 'Persentase Jumlah Pengadaan Barang Milik Daerah Penunjang Urusan Barang Milik Daerah'],
            ['nama' => 'Jumlah Unit Peralatan dan Mesin Lainnya yang Disediakan'],
            ['nama' => 'Persentase Jumlah Jenis Penyediaan Jasa Penunjang Urusan'],
            ['nama' => 'Jumlah Laporan Penyediaan Jasa Komunikasi, Sumber Daya Air dan Listrik yang Disediakan'],
            ['nama' => 'Jumlah Laporan Penyediaan Jasa Pelayanan Umum Kantor yang Disediakan'],
            ['nama' => 'Persentase Jumlah Barang Milik Daerah Dalam Kondisi Baik'],
            ['nama' => 'Jumlah Kendaraan Perorangan Dinas atau Kendaraan Dinas Jabatan yang Dipelihara'],
            ['nama' => 'Jumlah Kendaraan Dinas Operasional atau Lapangan yang Dipelihara'],
            ['nama' => 'Jumlah Peralatan dan Mesin Lainnya yang Dipelihara'],
            ['nama' => 'Jumlah Gedung Kantor dan Bangunan Lainnya yang Dipelihara'],
            ['nama' => 'Persentase terlaksananya pengelolaan keuangan daerah'],
            ['nama' => 'Ketepatan waktu penetapan dokumen Penganggaran dan Deviasi Realisasi Belanja'],
            ['nama' => 'Jumlah Dokumen KUA dan PPAS yang Disusun'],
            ['nama' => 'Jumlah Dokumen Perubahan KUA dan Perubahan PPAS yang Disusun'],
            ['nama' => 'Jumlah RKA-SKPD yang Diverifikasi'],
            ['nama' => 'Jumlah Perubahan RKA-SKPD yang Diverifikasi'],
            ['nama' => 'Jumlah DPA-SKPD yang diverifikasi'],
            ['nama' => 'Jumlah Perubahan DPA-SKPD yang Diverifikasi'],
            ['nama' => 'Jumlah Peraturan Daerah tentang APBD dan Peraturan Kepala Daerah tentang Penjabaran APBD'],
            ['nama' => 'Jumlah Peraturan Daerah tentang Perubahan APBD'],
            ['nama' => 'Jumlah Dokumen Regulasi serta Kebijakan Bidang Anggaran'],
            ['nama' => 'Jumlah Orang yang Mengikuti Pembinaan Perencanaan Penganggaran Daerah'],
            ['nama' => 'Jumlah Dokumen Hasil Koordinasi dan Pengelolaan Kas Daerah'],
            ['nama' => 'Jumlah Laporan Hasil Pengelolaan Sisa Lebih Perhitungan Anggaran Tahun Sebelumnya'],
            ['nama' => 'Jumlah Dokumen Hasil Pengendalian dan Penerbitan Anggaran Kas dan SPD'],
            ['nama' => 'Jumlah Dokumen Hasil Penatausahaan Pembiayaan Daerah'],
            ['nama' => 'Jumlah Dokumen Hasil Koordinasi Fasilitasi Asistensi Sinkronisasi Supervisi Monitoring Evaluasi'],
            ['nama' => 'Jumlah Dokumen Hasil Koordinasi Pelaksanaan Kerja Sama dan Pemantauan Transaksi Non Tunai'],
            ['nama' => 'Jumlah Laporan Realisasi Penerimaan dan Pengeluaran Kas Daerah Laporan Aliran Kas'],
            ['nama' => 'Jumlah Dokumen Hasil Koordinasi Pelaksanaan Piutang dan Utang Daerah'],
            ['nama' => 'Jumlah Dokumen Hasil Rekonsiliasi Data Penerimaan dan Pengeluaran Kas'],
            ['nama' => 'Jumlah Administrasi Petunjuk Keuangan Teknis yang Berkaitan dengan Penerimaan'],
            ['nama' => 'Jumlah Orang yang Mengikuti Pembinaan Penatausahaan Keuangan Pemerintah'],
            ['nama' => 'Persentase OPD dengan Laporan Keuangan kategori baik'],
            ['nama' => 'Jumlah Dokumen Hasil Rekonsiliasi dan Verifikasi Aset Kewajiban Ekuitas Pendapatan'],
            ['nama' => 'Jumlah Laporan Keuangan SKPD BLUD dan Laporan Keuangan Pemerintah Daerah'],
            ['nama' => 'Jumlah Rancangan Peraturan Daerah tentang Pertanggungjawaban Pelaksanaan APBD'],
            ['nama' => 'Jumlah Dokumen Hasil Koordinasi Sinkronisasi dan Penyelesaian Tuntutan Perbendaharaan'],
            ['nama' => 'Jumlah Orang yang Mengikuti Pembinaan Akuntansi Pelaporan dan Pertanggungjawaban'],
            ['nama' => 'Persentase Penyerapan Belanja Daerah'],
            ['nama' => 'Jumlah Laporan Hasil Analisis Perencanaan dan Penyaluran Bantuan Keuangan'],
            ['nama' => 'Jumlah Laporan Hasil Pengelolaan Dana Darurat dan Mendesak'],
            ['nama' => 'Jumlah Laporan Hasil Pengelolaan Dana bagi Hasil Kabupaten/Kota'],
            ['nama' => 'Persentase Jumlah Pengelolaan Data dan Implementasi Sistem Informasi Pemerintah Daerah'],
            ['nama' => 'Jumlah Dokumen Hasil Inventarisasi dan Analisis Data Bidang Keuangan Daerah'],
            ['nama' => 'Jumlah Orang yang Mengikuti Pembinaan Sistem Informasi Pemerintah Daerah Bidang Keuangan'],
            ['nama' => 'Persentase BMD yang terkelola dengan tertib dan baik'],
            ['nama' => 'Persentase Kesesuaian pemanfaatan BMD terhadap Perencanaan Pengelolaan BMD'],
            ['nama' => 'Jumlah Standar Harga yang Disusun'],
            ['nama' => 'Jumlah Laporan Hasil Inventarisasi (LHI) Barang Milik Daerah'],
            ['nama' => 'Jumlah Laporan Hasil Pengamanan Barang Milik Daerah'],
        ];

        foreach ($indikators as $indikator) {
            Indikator::firstOrCreate(['nama' => $indikator['nama']]);
        }
    }
}

