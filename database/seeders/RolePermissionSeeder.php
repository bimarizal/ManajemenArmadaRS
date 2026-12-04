<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Daftar permission per modul.
     *
     * @return array<string, string>
     */
    public static function permissions(): array
    {
        return [
            'dashboard.view' => 'Melihat dashboard',

            'vehicles.view' => 'Melihat data kendaraan',
            'vehicles.manage' => 'Menambah/mengubah/menghapus kendaraan',
            'drivers.view' => 'Melihat data driver',
            'drivers.manage' => 'Menambah/mengubah/menghapus driver',
            'references.manage' => 'Mengelola data referensi (SPBU, bengkel, kategori, jenis servis)',

            'fuel.view' => 'Melihat laporan BBM semua driver',
            'fuel.create' => 'Mengisi laporan BBM',
            'fuel.verify' => 'Memverifikasi laporan BBM',
            'fuel.correct' => 'Mengoreksi data BBM',
            'fuel.lock' => 'Mengunci/membuka rekap BBM bulanan',

            'usages.view_all' => 'Melihat semua pemakaian unit',
            'usages.manage' => 'Mengatur penugasan & status unit',
            'usages.use' => 'Mencatat pemakaian unit sendiri',

            'problems.view' => 'Melihat semua laporan masalah',
            'problems.create' => 'Melaporkan kendaraan bermasalah',
            'problems.verify' => 'Memverifikasi laporan masalah',

            'services.view' => 'Melihat data servis',
            'services.manage' => 'Mencatat servis',
            'services.request' => 'Mengajukan servis/perbaikan',
            'services.approve' => 'Menyetujui pengajuan servis',

            'documents.view' => 'Melihat dokumen kendaraan',
            'documents.manage' => 'Mengelola dokumen kendaraan',

            'reports.view' => 'Melihat laporan',
            'reports.export' => 'Export laporan Excel/PDF',

            'users.manage' => 'Mengelola user dan role',
            'settings.manage' => 'Mengelola pengaturan',
            'audit.view' => 'Melihat audit log',
        ];
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::permissions() as $name => $label) {
            Permission::findOrCreate($name, 'web');
        }

        $kasubag = Role::findOrCreate(User::ROLE_KASUBAG, 'web');
        $pjGarasi = Role::findOrCreate(User::ROLE_PJ_GARASI, 'web');
        $driver = Role::findOrCreate(User::ROLE_DRIVER, 'web');

        $kasubag->syncPermissions(array_keys(self::permissions()));

        $pjGarasi->syncPermissions([
            'dashboard.view',
            'vehicles.view', 'vehicles.manage',
            'drivers.view', 'drivers.manage',
            'references.manage',
            'fuel.view', 'fuel.verify',
            'usages.view_all', 'usages.manage',
            'problems.view', 'problems.verify',
            'services.view', 'services.manage', 'services.request',
            'documents.view', 'documents.manage',
            'reports.view', 'reports.export',
        ]);

        $driver->syncPermissions([
            'dashboard.view',
            'vehicles.view',
            'fuel.create',
            'usages.use',
            'problems.create',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
