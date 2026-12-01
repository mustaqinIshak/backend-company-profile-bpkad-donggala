<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Permission;
use App\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Data master permission, dipindahkan dari config/permissions.php
        $permissions = [
            // General
            'view_dashboard'        => 'Melihat halaman dashboard',
            'manage_own_account'    => 'Mengubah password dan melihat akun sendiri',
            
            // Konten
            'manage_profile'        => 'Mengelola profil instansi',
            'manage_jumbotron'      => 'Mengelola slide jumbotron',
            'manage_organisasi'     => 'Mengelola struktur organisasi dan jabatan',
            'manage_berita'         => 'Membuat, mengedit, dan menghapus berita',
            'manage_layanan'        => 'Membuat, mengedit, dan menghapus layanan',
            
            // Kontak
            'view_kontak'           => 'Melihat pesan kontak masuk',
            'manage_kontak'         => 'Memperbarui status dan menghapus pesan kontak',
            
            // Tamu Loby
            'view_tamu'             => 'Melihat daftar tamu loby',
            'manage_tamu'           => 'Menerima, menolak, checkout, dan menghapus tamu',
            
            // Surat Masuk
            'view_surat_masuk'      => 'Melihat surat masuk',
            'manage_surat_masuk'    => 'Mencatat, mengedit, dan menghapus surat masuk',
            
            // Disposisi
            'view_disposisi'        => 'Melihat disposisi',
            'manage_disposisi'      => 'Membuat dan memperbarui status disposisi',
            'reply_disposisi'       => 'Membalas disposisi (catatan balasan)',
            
            // Surat Keluar
            'view_surat_keluar'     => 'Melihat surat keluar',
            'manage_surat_keluar'   => 'Membuat draft, mengedit, mengirim, dan mengarsipkan surat keluar',
            'approve_surat_keluar'  => 'Menyetujui surat keluar (khusus pimpinan)',
            
            // Master Data - Bidang, Program, Kegiatan, etc (Admin only)
            'view_master_data'      => 'Melihat master data (bidang, program, kegiatan, indikator, satuan)',
            'manage_bidang'         => 'Membuat, mengedit, dan menghapus bidang',
            'manage_program'        => 'Membuat, mengedit, dan menghapus program',
            'manage_kegiatan'       => 'Membuat, mengedit, dan menghapus kegiatan',
            'manage_subkegiatan'    => 'Membuat, mengedit, dan menghapus sub kegiatan',
            'manage_indikator'      => 'Membuat, mengedit, dan menghapus indikator',
            'manage_satuan'         => 'Membuat, mengedit, dan menghapus satuan',
            
            // Tahapan Anggaran (Admin only)
            'view_tahapan_anggaran' => 'Melihat tahapan anggaran',
            'manage_tahapan_anggaran' => 'Membuat, mengedit, dan menghapus tahapan anggaran',
            
            // Kerangka Kinerja (Admin + Staff)
            'view_kerangka_kinerja' => 'Melihat kerangka kinerja',
            'create_kerangka_kinerja' => 'Membuat kerangka kinerja (admin only)',
            'edit_kerangka_kinerja'   => 'Mengedit kerangka kinerja (admin only)',
            'delete_kerangka_kinerja' => 'Menghapus kerangka kinerja (admin only)',
            
            // Realisasi Kinerja (Staff + Admin)
            'view_realisasi_kinerja' => 'Melihat realisasi kinerja bidang sendiri atau semua bidang',
            'create_realisasi_kinerja' => 'Membuat realisasi kinerja untuk bidang sendiri',
            'edit_realisasi_kinerja'   => 'Mengedit realisasi kinerja',
            'delete_realisasi_kinerja' => 'Menghapus realisasi kinerja',
            
            // Laporan Realisasi (Admin only)
            'view_laporan_realisasi' => 'Melihat laporan realisasi tahunan konsolidasi',
            'export_laporan_realisasi' => 'Export laporan realisasi ke Excel',
            
            // Dashboard Analytics (Admin only)
            'view_dashboard_analytics' => 'Melihat dashboard monitoring kinerja dan forecasting',
            
            // Admin Management
            'manage_admin_users'    => 'Mengelola akun admin dan role (super_admin)',
        ];

        // 1. Insert/Update semua permissions ke tabel `permissions`
        $permissionModels = [];
        foreach ($permissions as $name => $description) {
            $permissionModels[$name] = Permission::updateOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }

        // Mapping dari config/permissions.php lama
        $rolePermissions = [
            'super_admin' => array_keys($permissions), // Beri seluruhnya via database

            'admin' => [
                'view_dashboard', 'manage_own_account',
                // Content Management
                'manage_profile', 'manage_jumbotron', 'manage_organisasi', 'manage_berita', 'manage_layanan',
                // Kontak & Tamu
                'view_kontak', 'manage_kontak', 'view_tamu', 'manage_tamu',
                // Surat
                'view_surat_masuk', 'manage_surat_masuk', 'view_disposisi', 'manage_disposisi',
                'reply_disposisi', 'view_surat_keluar', 'manage_surat_keluar',
                // Master Data
                'view_master_data', 'manage_bidang', 'manage_program', 'manage_kegiatan',
                'manage_subkegiatan', 'manage_indikator', 'manage_satuan',
                // Tahapan & Kerangka
                'view_tahapan_anggaran', 'manage_tahapan_anggaran',
                'view_kerangka_kinerja', 'create_kerangka_kinerja', 'edit_kerangka_kinerja', 'delete_kerangka_kinerja',
                // Realisasi & Laporan
                'view_realisasi_kinerja', 'create_realisasi_kinerja', 'edit_realisasi_kinerja', 'delete_realisasi_kinerja',
                'view_laporan_realisasi', 'export_laporan_realisasi',
                'view_dashboard_analytics',
            ],

            'staff' => [
                'view_dashboard', 'manage_own_account',
                // Realisasi Kinerja - Staff input untuk bidang sendiri
                'view_kerangka_kinerja', 'view_realisasi_kinerja',
                'create_realisasi_kinerja', 'edit_realisasi_kinerja', 'delete_realisasi_kinerja',
            ],

            'resepsionis' => [
                'view_dashboard', 'manage_own_account', 'view_kontak', 'manage_kontak',
                'view_tamu', 'manage_tamu'
            ],

            'petugas_surat' => [
                'view_dashboard', 'manage_own_account', 'view_surat_masuk', 'manage_surat_masuk',
                'view_disposisi', 'manage_disposisi', 'reply_disposisi', 'view_surat_keluar',
                'manage_surat_keluar'
            ],

            'pimpinan' => [
                'view_dashboard', 'manage_own_account', 'view_surat_masuk', 'view_disposisi',
                'manage_disposisi', 'reply_disposisi', 'view_surat_keluar', 'approve_surat_keluar',
                // Pimpinan bisa lihat realisasi (read-only)
                'view_kerangka_kinerja', 'view_realisasi_kinerja', 'view_laporan_realisasi',
                'view_dashboard_analytics',
            ],
        ];

        // 2. Hubungkan permission ke role di tabel `permission_role`
        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                // Konversi array string permission ke array of ID
                $permissionIds = collect($perms)->map(function ($pName) use ($permissionModels) {
                    return $permissionModels[$pName]->id ?? null;
                })->filter()->toArray();

                // Sync: menggantikan yang lama dengan ini
                $role->permissions()->sync($permissionIds);
            }
        }
    }
}
