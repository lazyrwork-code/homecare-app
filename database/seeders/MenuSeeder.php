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

        // ==========================================
        // Group 1: Menu
        // ==========================================
        $menu = MenuGroup::create(['title' => 'Menu', 'order' => 1]);

        MenuItem::create([
            'menu_group_id' => $menu->id,
            'name'          => 'Dashboard',
            'path'          => '/dashboard',
            'icon'          => 'GridIcon',
            'order'         => 1,
        ]);

        MenuItem::create([
            'menu_group_id' => $menu->id,
            'name'          => 'Setting',
            'path'          => '/setting',
            'icon'          => 'SettingsIcon',
            'order'         => 2,
        ]);

        // ==========================================
        // Group 2: Master Data
        // ==========================================
        $master = MenuGroup::create(['title' => 'Master Data', 'order' => 2]);

        MenuItem::create([
            'menu_group_id' => $master->id,
            'name'          => 'Admin',
            'path'          => '/admins',
            'icon'          => 'TableIcon',
            'order'         => 1,
        ]);

        MenuItem::create([
            'menu_group_id' => $master->id,
            'name'          => 'Pengguna',
            'path'          => '/user',
            'icon'          => 'TableIcon',
            'order'         => 2,
        ]);

        MenuItem::create([
            'menu_group_id' => $master->id,
            'name'          => 'Caregivers',
            'path'          => '/caregiver',
            'icon'          => 'TableIcon',
            'order'         => 3,
        ]);

        MenuItem::create([
            'menu_group_id' => $master->id,
            'name'          => 'Pasien',
            'path'          => '/patient',
            'icon'          => 'TableIcon',
            'order'         => 4,
        ]);

        MenuItem::create([
            'menu_group_id' => $master->id,
            'name'          => 'Alamat Pengguna',
            'path'          => '/address',
            'icon'          => 'TableIcon',
            'order'         => 5,
        ]);

        MenuItem::create([
            'menu_group_id' => $master->id,
            'name'          => 'Calendar',
            'path'          => '/calendar',
            'icon'          => 'CalenderIcon',
            'order'         => 6,
        ]);

        MenuItem::create([
            'menu_group_id' => $master->id,
            'name'          => 'User Profile',
            'path'          => '/profile',
            'icon'          => 'UserCircleIcon',
            'order'         => 7,
        ]);

        $forms = MenuItem::create([
            'menu_group_id' => $master->id,
            'name'          => 'Forms',
            'icon'          => 'ListIcon',
            'order'         => 8,
        ]);

        MenuItem::create([
            'menu_group_id' => $master->id,
            'parent_id'     => $forms->id,
            'name'          => 'Form Elements',
            'path'          => '/form-elements',
            'order'         => 1,
        ]);

        // ==========================================
        // Group 3: Others
        // ==========================================
        $others = MenuGroup::create(['title' => 'Others', 'order' => 3]);

        $charts = MenuItem::create([
            'menu_group_id' => $others->id,
            'name'          => 'Charts',
            'icon'          => 'PieChartIcon',
            'order'         => 1,
        ]);
        MenuItem::create([
            'menu_group_id' => $others->id,
            'parent_id'     => $charts->id,
            'name'          => 'Line Chart',
            'path'          => '/line-chart',
            'order'         => 1,
        ]);
        MenuItem::create([
            'menu_group_id' => $others->id,
            'parent_id'     => $charts->id,
            'name'          => 'Bar Chart',
            'path'          => '/bar-chart',
            'order'         => 2,
        ]);

        $ui = MenuItem::create([
            'menu_group_id' => $others->id,
            'name'          => 'Ui Elements',
            'icon'          => 'BoxCubeIcon',
            'order'         => 2,
        ]);
        foreach (['Alerts', 'Avatars', 'Badge', 'Buttons', 'Images', 'Videos'] as $i => $name) {
            MenuItem::create([
                'menu_group_id' => $others->id,
                'parent_id'     => $ui->id,
                'name'          => $name,
                'path'          => '/' . strtolower($name),
                'order'         => $i + 1,
            ]);
        }
    }
}