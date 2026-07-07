<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // Fuel
            [
                'key'   => 'fuel_price_per_litre',
                'value' => '1.50',
                'label' => 'Fuel Price Per Litre (GBP)',
                'type'  => 'number',
            ],

            // Sign-ups
            [
                'key'   => 'signup_cutoff_days',
                'value' => '7',
                'label' => 'Sign-up lock period (days before show)',
                'type'  => 'number',
            ],
            [
                'key'   => 'signup_locked_message',
                'value' => 'Sign-ups are locked {days} days before the show. Contact your {role} to make changes.',
                'label' => 'Sign-up locked message (use {days} and {role} as placeholders)',
                'type'  => 'textarea',
            ],
            [
                'key'   => 'max_car_seats',
                'value' => '20',
                'label' => 'Maximum car seats (member signup override)',
                'type'  => 'number',
            ],
            [
                'key'   => 'max_notes_length',
                'value' => '500',
                'label' => 'Maximum signup notes length (characters)',
                'type'  => 'number',
            ],

            // User profiles (admin forms)
            [
                'key'   => 'max_user_car_seats',
                'value' => '9',
                'label' => 'Maximum car seats (user profile)',
                'type'  => 'number',
            ],
            [
                'key'   => 'min_mpg',
                'value' => '10',
                'label' => 'Minimum MPG (user profile)',
                'type'  => 'number',
            ],
            [
                'key'   => 'max_mpg',
                'value' => '200',
                'label' => 'Maximum MPG (member account update)',
                'type'  => 'number',
            ],
            [
                'key'   => 'max_mpg_admin',
                'value' => '150',
                'label' => 'Maximum MPG (admin user form)',
                'type'  => 'number',
            ],
            [
                'key'   => 'password_min_length',
                'value' => '8',
                'label' => 'Minimum password length',
                'type'  => 'number',
            ],

            // Emails
            [
                'key'   => 'email_contact_role',
                'value' => 'Group Reeve',
                'label' => 'Contact role shown in email footers',
                'type'  => 'text',
            ],

            // Data retention
            [
                'key'   => 'data_retention_years',
                'value' => '1',
                'label' => 'User data retention period (years)',
                'type'  => 'number',
            ],
            [
                'key'   => 'audit_log_retention_years',
                'value' => '2',
                'label' => 'Audit log retention period (years)',
                'type'  => 'number',
            ],

            [
                'key'   => 'diagnostics_enabled',
                'value' => '1',
                'label' => 'Enable diagnostic/debug endpoints (/debug) — exposes PII, disable in production',
                'type'  => 'boolean',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
