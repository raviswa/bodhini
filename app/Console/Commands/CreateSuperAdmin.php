<?php

namespace App\Console\Commands;

use App\Actions\Authorization\GrantSystemRole;
use App\Actions\Fortify\PasswordValidationRules;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateSuperAdmin extends Command
{
    use PasswordValidationRules;

    /**
     * @var string
     */
    protected $signature = 'skuul:create-super-admin
                            {--name= : Full name of the platform administrator}
                            {--email= : Email address for sign-in}
                            {--password= : Sign-in password (min 8 characters)}';

    /**
     * @var string
     */
    protected $description = 'Creates a platform administrator (super admin)';

    public function handle(GrantSystemRole $grantSystemRole): int
    {
        try {
            [$name, $email, $password] = $this->resolveCredentials();

            $validator = Validator::make([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $password,
            ], [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'string', new_email_rule()],
                'password' => $this->passwordRules(),
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $this->error($error);
                }

                return self::FAILURE;
            }

            $superAdmin = User::query()->where('email', $email)->first();

            if ($superAdmin === null) {
                $superAdmin = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                ]);
            } else {
                $superAdmin->forceFill([
                    'name' => $name,
                    'password' => Hash::make($password),
                ])->save();
            }

            $superAdmin->forceFill([
                'account_status' => AccountStatus::Active,
                'email_verified_at' => $superAdmin->email_verified_at ?? now(),
            ])->save();

            $grantSystemRole->grant($superAdmin, Role::PlatformAdmin);

            $this->info("Platform administrator ready: {$superAdmin->email}");

            return self::SUCCESS;
        } catch (\Throwable $th) {
            $this->error('Could not create super admin');
            $this->error($th->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolveCredentials(): array
    {
        $name = $this->option('name');
        $email = $this->option('email');
        $password = $this->option('password');

        if (is_string($name) && $name !== '' && is_string($email) && $email !== '' && is_string($password) && $password !== '') {
            return [$name, $email, $password];
        }

        if ($this->option('no-interaction')) {
            throw new \InvalidArgumentException('Pass --name, --email, and --password when using --no-interaction.');
        }

        $this->newLine();
        $this->alert('Creating platform administrator');

        do {
            $name = text('Full name?', required: true, validate: fn (string $value) => match (true) {
                strlen($value) < 3 => 'The name must be at least 3 characters.',
                strlen($value) > 100 => 'The name must not exceed 100 characters.',
                default => null,
            });
            $email = text('Email?', required: true, validate: fn (string $value) => match (true) {
                strlen($value) < 3 => 'The email must be at least 3 characters.',
                strlen($value) > 100 => 'The email must not exceed 100 characters.',
                filter_var($value, FILTER_VALIDATE_EMAIL) === false => 'The email must be a valid email address.',
                default => null,
            });
            $password = password(
                'What is your password?',
                required: true,
                placeholder: 'Minimum 8 characters...',
                validate: fn (string $value) => match (true) {
                    strlen($value) < 8 => 'The password must be at least 8 characters.',
                    default => null,
                }
            );
            $passwordConfirmation = password(
                'Confirm your password?',
                required: true,
                placeholder: 'Input the same password...',
                validate: fn (string $value) => match (true) {
                    $value !== $password => 'The password confirmation does not match.',
                    default => null,
                }
            );

            $validator = Validator::make([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ], [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'string', new_email_rule()],
                'password' => $this->passwordRules(),
            ]);

            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
        } while ($validator->fails());

        return [$name, $email, $password];
    }
}
