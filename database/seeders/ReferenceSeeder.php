<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Permission;
use App\Models\RejectionReason;
use App\Models\Role;
use Illuminate\Database\Seeder;

class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug' => 'visitor', 'name' => 'Visiteur', 'description' => 'Consultation publique et demandes de contact.'],
            ['slug' => 'member', 'name' => 'Membre', 'description' => 'Compte particulier inscrit.'],
            ['slug' => 'individual', 'name' => 'Particulier', 'description' => 'Propriétaire particulier.'],
            ['slug' => 'professional', 'name' => 'Professionnel', 'description' => 'Agence ou promoteur validé.'],
            ['slug' => 'moderator', 'name' => 'Modérateur', 'description' => 'Modération des annonces.'],
            ['slug' => 'functional_admin', 'name' => 'Administrateur fonctionnel', 'description' => 'Gestion des utilisateurs et des contenus.'],
            ['slug' => 'technical_admin', 'name' => 'Administrateur technique', 'description' => 'Paramètres, journaux et intégrations.'],
            ['slug' => 'super_admin', 'name' => 'Super-administrateur', 'description' => 'Accès complet à la plateforme.'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }

        $permissions = [
            ['slug' => 'manage-users', 'name' => 'Gérer les utilisateurs'],
            ['slug' => 'moderate-listings', 'name' => 'Modérer les annonces'],
            ['slug' => 'manage-settings', 'name' => 'Gérer les paramètres'],
            ['slug' => 'view-audit', 'name' => 'Consulter les journaux'],
            ['slug' => 'export-data', 'name' => 'Exporter les données'],
            ['slug' => 'manage-certifications', 'name' => 'Gérer les certifications'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['slug' => $permission['slug']], $permission);
        }

        $permissionIds = Permission::query()->pluck('id', 'slug');
        $matrix = [
            'moderator' => ['moderate-listings', 'view-audit'],
            'functional_admin' => ['manage-users', 'moderate-listings', 'manage-certifications', 'view-audit'],
            'technical_admin' => ['manage-settings', 'view-audit', 'export-data'],
            'super_admin' => $permissionIds->keys()->all(),
        ];

        foreach ($matrix as $slug => $slugs) {
            $role = Role::where('slug', $slug)->firstOrFail();
            $role->permissions()->sync(array_values($permissionIds->only($slugs)->all()));
        }

        $reasons = [
            ['label' => 'Photos non conformes', 'description' => 'Images floues, absentes ou non représentatives du bien.'],
            ['label' => 'Informations incohérentes', 'description' => 'Surface, prix ou localisation incohérents.'],
            ['label' => 'Annonce déjà publiée', 'description' => 'Doublon d’une annonce existante.'],
            ['label' => 'Coordonnées interdites', 'description' => 'Numéro ou e-mail direct visible dans la description.'],
            ['label' => 'Bien indisponible', 'description' => 'Le bien n’est plus à vendre ni à louer.'],
        ];

        foreach ($reasons as $reason) {
            RejectionReason::updateOrCreate(['label' => $reason['label']], $reason);
        }

        $settings = [
            'interest_percentage' => '5',
            'invitation_validity_days' => '30',
            'listing_report_threshold' => '3',
            'report_alert_threshold' => '3',
            'account_purge_days' => '30',
            'listing_expiry_days' => '90',
            'listing_warning_days' => '15',
        ];

        foreach ($settings as $key => $value) {
            AppSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
