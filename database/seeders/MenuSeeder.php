<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\MenuGroup;
use App\Models\MenuItem;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        MenuItem::truncate();
        MenuGroup::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->seedMenu();
        $this->seedManajemen();
        $this->seedMasterData();
    }

    // =========================================================
    // Group 1 — Menu
    // =========================================================
    private function seedMenu(): void
    {
        $group = MenuGroup::create(['title' => 'Menu', 'order' => 1]);

        $this->createItem($group->id, 'Dashboard', '/dashboard', 'GridIcon', 1);
    }

    // =========================================================
    // Group 2 — Manajemen
    // =========================================================
    private function seedManajemen(): void
    {
        $group = MenuGroup::create(['title' => 'Manajemen', 'order' => 2]);

        // Parent: Pengguna
        $pengguna = $this->createItem($group->id, 'Pengguna', null, 'UserCircleIcon', 1);
        $this->createItem($group->id, 'Admin',        '/admins',        'TableIcon', 1, false, true,  $pengguna->id);
        $this->createItem($group->id, 'Pengguna',     '/pengguna',      'TableIcon', 2, false, false, $pengguna->id);
        $this->createItem($group->id, 'Caregiver',    '/caregiver',     'TableIcon', 3, false, false, $pengguna->id);
        $this->createItem($group->id, 'Shift',        '/shifts',        null,        4, false, true,  $pengguna->id);
        $this->createItem($group->id, 'Assign Shift', '/assign-shift',  null,        5, false, true,  $pengguna->id);

        // Parent: Data Pasien
        $pasien = $this->createItem($group->id, 'Data Pasien', null, 'PageIcon', 2);
        $this->createItem($group->id, 'Pasien',          '/patient', 'TableIcon', 1, false, false, $pasien->id);
        $this->createItem($group->id, 'Alamat Pengguna', '/address', 'TableIcon', 2, false, false, $pasien->id);
    }

    // =========================================================
    // Group 3 — Master Data
    // =========================================================
    private function seedMasterData(): void
    {
        $group = MenuGroup::create(['title' => 'Master Data', 'order' => 3]);

        $this->createItem($group->id, 'Layanan', '/layanan', 'ListIcon', 0);

        // Parent: Konten
        $konten = $this->createItem($group->id, 'Konten', null, 'DocsIcon', 2);
        $this->createItem($group->id, 'Berita',           '/berita',           null, 1, false, false, $konten->id);
        $this->createItem($group->id, 'Kebijakan Privasi','/kebijakan-privasi', null, 2, false, false, $konten->id);
        $this->createItem($group->id, 'FAQ',              '/faq',              null, 0, true,  false, $konten->id);

        // Parent: Wilayah
        $wilayah = $this->createItem($group->id, 'Wilayah', null, 'SettingsIcon', 1);
        $this->createItem($group->id, 'Sinkronisasi Wilayah', '/wilayah/sync',    null, 0, true, false, $wilayah->id);
        $this->createItem($group->id, 'Master Wilayah',       '/wilayah/master',  null, 1, true, false, $wilayah->id);
        $this->createItem($group->id, 'Wilayah Operasional',  '/regions',         null, 2, true, false, $wilayah->id);

        // Parent: Rating
        $rating = $this->createItem($group->id, 'Rating', null, 'StaredIcon', 3, true);
        $this->createItem($group->id, 'Rating',           '/rating',          null, 1, false, false, $rating->id);
        $this->createItem($group->id, 'Kategori Rating',  '/rating-category', null, 2, true,  false, $rating->id);

        $this->createItem($group->id, 'Pengaturan', '/setting', 'SettingsIcon', 5);
    }

    // =========================================================
    // Helper
    // =========================================================
    private function createItem(
        int     $groupId,
        string  $name,
        ?string $path,
        ?string $icon,
        int     $order,
        bool    $isNew    = false,
        bool    $isPro    = false,
        ?int    $parentId = null,
    ): MenuItem {
        return MenuItem::create([
            'menu_group_id' => $groupId,
            'parent_id'     => $parentId,
            'name'          => $name,
            'path'          => $path,
            'icon'          => $icon,
            'is_new'        => $isNew,
            'is_pro'        => $isPro,
            'is_active'     => true,
            'order'         => $order,
        ]);
    }
}