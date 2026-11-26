<?php

namespace App\Actions\Installation;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Authorization\GrantSystemRole;
use App\Enums\AccountStatus;
use App\Enums\AuditAction;
use App\Enums\Role;
use App\Models\Installation;
use App\Models\School;
use App\Models\User;
use App\Services\Installation\InstallationReadiness;
use Database\Seeders\RunInProductionSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InstallApplication
{
    public function __construct(
        private GrantSystemRole $grantSystemRole,
        private RecordAuditEvent $recordAuditEvent,
        private InstallationReadiness $readiness,
    ) {}

    /**
     * @param array{
     *     admin_name: string,
     *     admin_email: string,
     *     admin_password: string,
     *     locale?: string|null
     * } $data
     */
    public function install(array $data): Installation
    {
        if (!$this->readiness->ready()) {
            throw new \InvalidArgumentException('Complete the installer checks before continuing.');
        }

        $locale = $data['locale'] ?? config('app.locale');
        $locale = is_string($locale) && array_key_exists($locale, config('app.supported_locales', []))
            ? $locale
            : (string) config('app.fallback_locale');
        app()->setLocale($locale);

        return DB::transaction(function () use ($data, $locale): Installation {
            if (Installation::withoutGlobalScopes()->lockForUpdate()->exists()) {
                throw new \InvalidArgumentException('The application is already installed.');
            }

            if (User::query()->exists() || School::query()->exists()) {
                throw new \InvalidArgumentException('This database already contains application data.');
            }

            Artisan::call('db:seed', [
                '--class' => RunInProductionSeeder::class,
                '--force' => true,
            ]);

            $admin = User::create([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => Hash::make($data['admin_password']),
            ]);
            $admin->forceFill([
                'account_status' => AccountStatus::Active,
                'email_verified_at' => now(),
            ])->save();

            $this->grantSystemRole->grant($admin, Role::PlatformAdmin);

            $installation = Installation::create([
                'lock_key' => 'application',
                'installed_by' => $admin->id,
                'organization_id' => null,
                'school_id' => null,
                'locale' => $locale,
                'demo_data_loaded' => false,
                'email_configured' => $this->readiness->emailConfigured(),
                'installed_at' => now(),
            ]);

            $this->recordAuditEvent->record(
                AuditAction::InstallationCompleted,
                $installation,
                [
                    'organization_id' => null,
                    'school_id' => null,
                    'demo_data_loaded' => false,
                ],
                $admin,
            );

            return $installation;
        }, attempts: 3);
    }
}
