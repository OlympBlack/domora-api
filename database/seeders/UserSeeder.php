<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = 'Password!2026';
        $accounts = [
            ['admin@domora.ma', 'Administrateur Domora', 'super_admin', 'Casablanca', 'active', 'none'],
            ['gesteur@domora.ma', 'Gestionnaire Domora', 'functional_admin', 'Rabat', 'active', 'none'],
            ['technique@domora.ma', 'Équipe technique', 'technical_admin', 'Casablanca', 'active', 'none'],
            ['moderateur@domora.ma', 'Service modération', 'moderator', 'Marrakech', 'active', 'none'],
            ['agence.atlas@domora.ma', 'Agence Atlas Immobilier', 'professional', 'Casablanca', 'active', 'approved'],
            ['mouna.immo@domora.ma', 'Mouna Immobilier', 'professional', 'Rabat', 'active', 'approved'],
            ['bashir.conseil@domora.ma', 'Bachir Conseil', 'professional', 'Tanger', 'active', 'approved'],
            ['cabinet.nova@domora.ma', 'Cabinet Nova', 'professional', 'Agadir', 'pending', 'pending'],
            ['amal@example.com', 'Amal Benali', 'individual', 'Casablanca', 'active', 'none'],
            ['karim@example.com', 'Karim Idrissi', 'individual', 'Rabat', 'active', 'none'],
            ['salma@example.com', 'Salma Alaoui', 'individual', 'Marrakech', 'active', 'none'],
            ['youssef@example.com', 'Youssef Amrani', 'individual', 'Tanger', 'active', 'none'],
            ['visiteur@example.com', 'Visiteur Domora', 'visitor', 'Fès', 'active', 'none'],
        ];

        foreach ($accounts as [$email, $name, $roleSlug, $city, $accountStatus, $professionalStatus]) {
            $professional = $roleSlug === 'professional';

            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $password,
                'phone' => '+212 6'.fake()->numerify('########'),
                'partner_type' => $professional ? 'professional' : 'individual',
                'company_name' => $professional ? $name : null,
                'registration_number' => $professional ? 'RC-'.fake()->numerify('######') : null,
                'professional_status' => $professionalStatus,
                'account_status' => $accountStatus,
                'city' => $city,
                'address' => fake()->streetAddress(),
                'bio' => 'Spécialiste de l’immobilier et de l’accompagnement des clients à '.$city.'.',
                'show_phone' => true,
                'show_email' => false,
                'consent_gcu_at' => now()->subMonths(3),
                'notification_preferences' => ['email' => true, 'push' => true],
            ]);

            $user->forceFill([
                'email_verified_at' => now()->subMonths(3),
                'email_verification_token' => null,
            ])->save();

            $user->roles()->sync([Role::where('slug', $roleSlug)->firstOrFail()->id]);
        }
    }
}
