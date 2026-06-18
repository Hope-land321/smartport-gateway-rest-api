<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'users.manage',
            'roles.manage',
            'transporteurs.manage',
            'transporteurs.view',
            'chauffeurs.manage',
            'chauffeurs.view',
            'vehicules.manage',
            'vehicules.view',
            'dossiers.create',
            'dossiers.view',
            'dossiers.validate',
            'dossiers.reject',
            'dossiers.manage',
            'documents.manage',
            'acces.generate',
            'acces.revoke',
            'acces.view',
            'incidents.manage',
            'terminaux.manage',
            'surveillance.manage',
            'reports.view',
            'dashboard.view',
            'scan.execute',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $roleAdmin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $roleSuperviseur = Role::firstOrCreate(['name' => 'superviseur', 'guard_name' => 'web']);
        $roleAgentValidation = Role::firstOrCreate(['name' => 'agent_validation', 'guard_name' => 'web']);
        $roleAgentSecurite = Role::firstOrCreate(['name' => 'agent_securite', 'guard_name' => 'web']);

        $roleAdmin->syncPermissions(Permission::all());

        $roleSuperviseur->syncPermissions([
            'transporteurs.view', 'transporteurs.manage',
            'chauffeurs.view', 'chauffeurs.manage',
            'vehicules.view', 'vehicules.manage',
            'dossiers.view', 'dossiers.create', 'dossiers.manage',
            'documents.manage', 'acces.view', 'acces.revoke',
            'incidents.manage', 'surveillance.manage',
            'reports.view', 'dashboard.view',
        ]);

        $roleAgentValidation->syncPermissions([
            'transporteurs.view', 'chauffeurs.view', 'chauffeurs.manage',
            'vehicules.view', 'vehicules.manage',
            'dossiers.view', 'dossiers.create', 'dossiers.validate', 'dossiers.reject',
            'documents.manage', 'acces.generate', 'acces.view',
        ]);

        $roleAgentSecurite->syncPermissions([
            'acces.view', 'incidents.manage', 'scan.execute',
        ]);

        $admin = User::firstOrCreate(
            ['email' => 'admin@smartport.bj'],
            [
                'id' => Str::uuid()->toString(),
                'nom' => 'Admin',
                'prenom' => 'SmartPort',
                'password' => Hash::make('password'),
                'mfa_active' => false,
                'statut' => 'actif',
            ]
        );

        if (!$admin->hasRole('admin')) {
            $admin->assignRole($roleAdmin);
        }
    }
}
