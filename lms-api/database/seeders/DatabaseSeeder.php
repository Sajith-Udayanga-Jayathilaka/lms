<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roles = [
            ['name' => 'admin', 'label' => 'Admin'],
            ['name' => 'librarian', 'label' => 'Librarian'],
            ['name' => 'staff', 'label' => 'Staff'],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['name' => $role['name']], $role);
        }

        $permissions = [
            ['name' => 'books.view', 'label' => 'View books'],
            ['name' => 'books.create', 'label' => 'Create books'],
            ['name' => 'books.update', 'label' => 'Update books'],
            ['name' => 'books.archive', 'label' => 'Archive books'],
            ['name' => 'students.view', 'label' => 'View students'],
            ['name' => 'students.create', 'label' => 'Create students'],
            ['name' => 'students.update', 'label' => 'Update students'],
            ['name' => 'students.archive', 'label' => 'Archive students'],
            ['name' => 'issues.view', 'label' => 'View book issues'],
            ['name' => 'issues.create', 'label' => 'Create book issues'],
            ['name' => 'issues.return', 'label' => 'Return issued books'],
            ['name' => 'users.manage', 'label' => 'Manage user roles'],
            ['name' => 'roles.manage', 'label' => 'Manage role permissions'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(['name' => $permission['name']], $permission);
        }

        $permissionIdsByName = Permission::query()->pluck('id', 'name');

        $adminPermissions = $permissionIdsByName->values()->all();
        $librarianPermissions = [
            $permissionIdsByName['books.view'],
            $permissionIdsByName['books.create'],
            $permissionIdsByName['books.update'],
            $permissionIdsByName['books.archive'],
            $permissionIdsByName['students.view'],
            $permissionIdsByName['students.create'],
            $permissionIdsByName['students.update'],
            $permissionIdsByName['students.archive'],
            $permissionIdsByName['issues.view'],
            $permissionIdsByName['issues.create'],
            $permissionIdsByName['issues.return'],
        ];
        $staffPermissions = [
            $permissionIdsByName['books.view'],
            $permissionIdsByName['students.view'],
            $permissionIdsByName['issues.view'],
        ];

        Role::query()->where('name', 'admin')->first()?->permissions()->sync($adminPermissions);
        Role::query()->where('name', 'librarian')->first()?->permissions()->sync($librarianPermissions);
        Role::query()->where('name', 'staff')->first()?->permissions()->sync($staffPermissions);

        $user = User::query()->updateOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'password' => Hash::make('password'),
        ]);

        $adminRole = Role::query()->where('name', 'admin')->first();

        if ($adminRole) {
            $user->roles()->sync([$adminRole->id]);
        }
    }
}
