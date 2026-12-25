<?php

declare(strict_types=1);

namespace Database\Seeders\Auth;

use App\Enums\PermissionType;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $accessAdminPermission = Permission::firstOrCreate(
            ['name' => PermissionType::ACCESS_ADMIN->value],
            ['created_at' => Carbon::now(), 'updated_at' => Carbon::now()]
        );

        $moderatePromosPermission = Permission::firstOrCreate(
            ['name' => PermissionType::MODERATE_PROMOS->value],
            ['created_at' => Carbon::now(), 'updated_at' => Carbon::now()]
        );

        $superAdminRole = Role::where('name', 'super-admin')->first();
        $adminRole = Role::where('name', 'admin')->first();
        $moderatorRole = Role::where('name', 'moderator')->first();

        $superAdminRole?->givePermissionTo([$accessAdminPermission, $moderatePromosPermission]);
        $adminRole?->givePermissionTo([$accessAdminPermission, $moderatePromosPermission]);
        $moderatorRole?->givePermissionTo([$accessAdminPermission, $moderatePromosPermission]);
    }
}
