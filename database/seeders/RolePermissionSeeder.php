<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['permission_name' => 'Dashboard', 'slug' => 'dashboard'],
            ['permission_name' => 'Pos', 'slug' => 'pos'],
            ['permission_name' => 'Orders', 'slug' => 'orders'],
            ['permission_name' => 'Customers', 'slug' => 'customers'],
            ['permission_name' => 'Payments', 'slug' => 'payments'],
            ['permission_name' => 'Products', 'slug' => 'products'],
            ['permission_name' => 'Categories', 'slug' => 'categories'],
            ['permission_name' => 'Inventory', 'slug' => 'inventory'],
            ['permission_name' => 'Reports', 'slug' => 'reports'],
            ['permission_name' => 'Settings', 'slug' => 'settings'],
            ['permission_name' => 'Units', 'slug' => 'units'],
            ['permission_name' => 'Types', 'slug' => 'types'],
            ['permission_name' => 'Barcodes', 'slug' => 'barcodes'],
            ['permission_name' => 'UserRoles', 'slug' => 'userroles'],
            ['permission_name' => 'Transactions', 'slug' => 'transactions'],
            ['permission_name' => 'BackupsDB', 'slug' => 'backupsdb'],
            ['permission_name' => 'AI Chat', 'slug' => 'ai-chat'],
        ];

        foreach ($permissions as $perm) {
            Permission::updateOrCreate(['slug' => $perm['slug']], $perm);
        }

        // Remove the old "backups" permission (detach from roles, then delete)
        $oldIds = Permission::where('slug', 'backups')->pluck('id');

        if ($oldIds->isNotEmpty()) {
            foreach (Role::all() as $role) {
                $role->permissions()->detach($oldIds->all());
            }
            Permission::whereIn('id', $oldIds)->delete();
        }

        $roles = [
            ['role_name' => 'Admin', 'description' => 'Full access'],
            ['role_name' => 'Staff', 'description' => 'Dashboard, Pos, Barcodes, Orders, Customers, Payments, Units, Types'],
            ['role_name' => 'Salse', 'description' => 'Dashboard, Pos, Orders, Customers, Payments, Reports, Units, Types'],
            ['role_name' => 'Stock', 'description' => 'Dashboard, Products, Categories, Inventory, Reports, Units, Types'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['role_name' => $role['role_name']], $role);
        }

        // Sync permissions for each role
        // Admin gets every permission, including 'ai-chat'.
        Role::where('role_name', 'Admin')->first()->permissions()->sync(Permission::pluck('id'));

        Role::where('role_name', 'Staff')->first()->permissions()->sync(
            Permission::whereIn('slug', ['dashboard','pos','barcodes','orders','customers','payments'])->pluck('id')
        );

        Role::where('role_name', 'Salse')->first()->permissions()->sync(
            Permission::whereIn('slug', ['dashboard','pos','orders','customers','payments','reports','units'])->pluck('id')
        );

        Role::where('role_name', 'Stock')->first()->permissions()->sync(
            Permission::whereIn('slug', ['products','categories','inventory','reports'])->pluck('id')
        );
    }
}