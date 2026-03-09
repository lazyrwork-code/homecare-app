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

    private function seedMenu(): void
    {
        $group = MenuGroup::create(['title' => 'Menu', 'order' => 1]);

        $this->createItem($group->id, 'Dashboard', '/dashboard', 'GridIcon', 1);
    }

    private function seedManajemen(): void
    {
        $group = MenuGroup::create(['title' => 'Manajemen', 'order' => 2]);

        // Parent: Pengguna
        $pengguna = $this->createItem($group->id, 'Pengguna', null, 'UserCircleIcon', 1);
        $this->createItem($group->id, 'Admin',     '/admins',    'TableIcon', 1, $pengguna->id);
        $this->createItem($group->id, 'Pengguna',  '/pengguna',  'TableIcon', 2, $pengguna->id);
        $this->createItem($group->id, 'Caregiver', '/caregiver', 'TableIcon', 3, $pengguna->id);

        // Parent: Data Pasien
        $pasien = $this->createItem($group->id, 'Data Pasien', null, 'PageIcon', 2);
        $this->createItem($group->id, 'Pasien',          '/patient', 'TableIcon', 1, $pasien->id);
        $this->createItem($group->id, 'Alamat Pengguna', '/address', 'TableIcon', 2, $pasien->id);
    }

    private function seedMasterData(): void
    {
        $group = MenuGroup::create(['title' => 'Master Data', 'order' => 3]);

        $this->createItem($group->id, 'Layanan',           '/layanan',            'ListIcon',  1);
        $this->createItem($group->id, 'FAQ',               '/faq',                'DocsIcon',  2);
        $this->createItem($group->id, 'Berita',            '/berita',             'PageIcon',  3);
        $this->createItem($group->id, 'Kebijakan Privasi', '/kebijakan-privasi',  'PageIcon',  4);
    }

    private function createItem(
        int $groupId,
        string $name,
        ?string $path,
        ?string $icon,
        int $order,
        ?int $parentId = null
    ): MenuItem {
        return MenuItem::create([
            'menu_group_id' => $groupId,
            'parent_id'     => $parentId,
            'name'          => $name,
            'path'          => $path,
            'icon'          => $icon,
            'order'         => $order,
        ]);
    }
}