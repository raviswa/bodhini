<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Actions\Jetstream\DeleteUser;
use App\Contracts\Autom8\Autom8Client;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Contracts\HoursStayedReader;
use App\Contracts\RazorpayPaymentGateway;
use App\Contracts\RazorpayQrGateway;
use App\Contracts\SubscriptionGateway;
use App\Enums\OrganizationPermission;
use App\Enums\PlatformPermission;
use App\Events\AccountStatusChanged;
use App\Exceptions\DemoAccountLocked;
use App\Exceptions\DemoChangeRefused;
use App\Exceptions\DemoDeletionRefused;
use App\Filesystem\DurableLocalAdapter;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureFeatureIsEnabled;
use App\Http\Middleware\RequireActiveSchool;
use App\Listeners\RecordAccountStatusChange;
use App\Listeners\RecordPermissionChanges;
use App\Livewire\UpdateProfileInformationForm;
use App\Models\User;
use App\Services\Academic\AcademicPeriodContext;
use App\Services\Attendance\ProgramHoursStayedReader;
use App\Services\Authorization\OrganizationPermissionScope;
use App\Services\Authorization\SystemPermissionScope;
use App\Services\Autom8\FakeAutom8Client;
use App\Services\Autom8\FakeAutom8PartnerClient;
use App\Services\Autom8\HttpAutom8Client;
use App\Services\Autom8\HttpAutom8PartnerClient;
use App\Services\Curriculum\InstructionalModelResolver;
use App\Services\Feature\FeatureManager;
use App\Services\Finance\Razorpay\FakeRazorpayQrClient;
use App\Services\Finance\Razorpay\RazorpayQrClient;
use App\Services\Finance\StubRazorpayPaymentGateway;
use App\Services\Import\SchoolOnboardingContext;
use App\Services\Modules\EffectiveOfferings;
use App\Services\Modules\ModuleRegistry;
use App\Services\Modules\ModuleSupportOverride;
use App\Services\School\DomainContext;
use App\Services\School\SchoolContext;
use App\Services\Storage\DurablePublicFileStore;
use App\Services\Subscription\ManualSubscriptionGateway;
use App\Support\ResendApiTransport;
use DateTimeInterface;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Encryption\Encrypter;
use Illuminate\Filesystem\LocalFilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Validator as BaseValidator;
use Laravel\Fortify\Fortify;
use Laravel\Jetstream\Jetstream;
use League\Flysystem\Filesystem as Flysystem;
use League\Flysystem\Local\LocalFilesystemAdapter as LocalAdapter;
use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use League\Flysystem\Visibility;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleComponents\ComponentContext;
use Throwable;

use function Livewire\on;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register application services.
     */
    public function register(): void
    {
        // Let the first-run screen render before APP_KEY exists. This key is
        // deliberately ephemeral; the installer replaces it before any
        // application session or user data is created.
        if (!filled(config('app.key'))) {
            $this->app->singleton('encrypter', function (): Encrypter {
                return new Encrypter(random_bytes(32), (string) config('app.cipher'));
            });
        }

        // Docker Desktop bind mounts on Windows drop many files from PHP's
        // RecursiveDirectoryIterator, so blade-icons misses lucide-chevron-*.
        // glob() sees the full set; write the manifest before components register.
        $this->ensureLucideIconManifest();

        // The address the request came in on is read once, before the school.
        $this->app->scoped(DomainContext::class);

        // Manual billing until a payment gateway is wired.
        $this->app->singleton(SubscriptionGateway::class, ManualSubscriptionGateway::class);

        $this->app->bind(HoursStayedReader::class, ProgramHoursStayedReader::class);

        $this->app->singleton(
            RazorpayPaymentGateway::class,
            StubRazorpayPaymentGateway::class,
        );

        $this->app->singleton(RazorpayQrGateway::class, function (): RazorpayQrGateway {
            if (app()->environment('testing') || config('razorpay_upi_qr.use_fake_client')) {
                return app(FakeRazorpayQrClient::class);
            }

            return app(RazorpayQrClient::class);
        });
        $this->app->singleton(FakeRazorpayQrClient::class);

        $this->app->singleton(Autom8PartnerClient::class, function (): Autom8PartnerClient {
            if (config('autom8.use_fake_client') || app()->environment('testing')) {
                return new FakeAutom8PartnerClient;
            }

            return app(HttpAutom8PartnerClient::class);
        });

        $this->app->singleton(Autom8Client::class, function (): Autom8Client {
            if (config('autom8.use_fake_channel_client') || app()->environment('testing')) {
                return new FakeAutom8Client;
            }

            return app(HttpAutom8Client::class);
        });

        $this->app->scoped(EffectiveOfferings::class);
        $this->app->scoped(ModuleRegistry::class);
        $this->app->scoped(ModuleSupportOverride::class);

        // One school context per request, shared by every query and policy.
        $this->app->scoped(SchoolContext::class);

        // One academic period per request, resolved after the school.
        $this->app->scoped(AcademicPeriodContext::class);

        // Authorization results must not leak between requests or workers.
        $this->app->scoped(SystemPermissionScope::class);

        // Organization memberships are read once per request.
        $this->app->scoped(OrganizationPermissionScope::class);

        // Feature answers are worked out once per request.
        $this->app->scoped(FeatureManager::class);

        // The instructional model of a cycle is read once per request.
        $this->app->scoped(InstructionalModelResolver::class);

        // Academic year created while applying a school onboarding workbook.
        $this->app->scoped(SchoolOnboardingContext::class);
    }

    public function boot(): void
    {
        Schema::defaultStringLength(100);

        Mail::extend('resend', fn (array $config): ResendApiTransport => new ResendApiTransport(
            (string) ($config['key'] ?? ''),
            (int) ($config['timeout'] ?? 10),
        ));

        Storage::extend('durable', function ($app, array $config) {
            $visibility = PortableVisibilityConverter::fromArray(
                $config['permissions'] ?? [],
                $config['directory_visibility'] ?? $config['visibility'] ?? Visibility::PRIVATE
            );

            $adapter = new DurableLocalAdapter(
                $config['root'],
                $app->make(DurablePublicFileStore::class),
                $visibility,
                $config['lock'] ?? LOCK_EX,
                LocalAdapter::DISALLOW_LINKS
            );

            $flysystem = new Flysystem($adapter, array_filter([
                'directory_visibility' => $config['directory_visibility'] ?? null,
                'disable_asserts' => $config['disable_asserts'] ?? null,
                'retain_visibility' => $config['retain_visibility'] ?? null,
                'temporary_url' => $config['temporary_url'] ?? null,
                'url' => $config['url'] ?? null,
                'visibility' => $config['visibility'] ?? null,
            ], fn (mixed $value): bool => $value !== null));

            return (new LocalFilesystemAdapter($flysystem, $adapter, $config))
                ->diskName('public');
        });

        // Global roles use the reserved Spatie system team and grant only
        // permissions assigned to their role.
        Gate::before(function ($user, string $ability): ?bool {
            if (app(SystemPermissionScope::class)->allows($user, $ability)) {
                return true;
            }

            // Global-only permissions cannot be granted in a school team.
            if (PlatformPermission::tryFrom($ability) !== null || OrganizationPermission::tryFrom($ability) !== null) {
                return false;
            }

            return null;
        });

        // Server logs can hold any school's data, so only the platform reads them.
        Gate::define('viewLogViewer', fn (?User $user): bool => $user?->can(PlatformPermission::ManagePlatform->value) ?? false);

        Event::listen(Registered::class, SendEmailVerificationNotification::class);

        // Sensitive changes go to the audit log as they happen.
        Event::listen(AccountStatusChanged::class, RecordAccountStatusChange::class);
        Event::subscribe(RecordPermissionChanges::class);

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)->by($request->email.$request->ip()));
        RateLimiter::for('two-factor', fn (Request $request): Limit => Limit::perMinute(5)->by($request->session()->get('login.id')));
        RateLimiter::for('autom8-lookup', fn (Request $request): Limit => Limit::perMinute(120)->by((string) $request->header('X-Autom8-Channel-Id', $request->ip())));

        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Jetstream::defaultApiTokenPermissions(['read']);
        Jetstream::permissions(['create', 'read', 'update', 'delete']);
        Jetstream::deleteUsersUsing(DeleteUser::class);
        Livewire::component('profile.update-profile-information-form', UpdateProfileInformationForm::class);

        $this->keepLivewireInsideItsSchool();
        $this->keepDatesInsideTheDatabase();
        $this->keepTheDemoWhole();
    }

    /**
     * Refuse every deletion a visitor asks for while demo mode is on, and
     * every change to how a demo account signs in.
     *
     * Only a request with a route can ask, so the scheduled reset and other
     * commands still change what they need to.
     */
    private function keepTheDemoWhole(): void
    {
        Event::listen('eloquent.deleting: *', function (): void {
            if (config('demo.enabled') && request()->route() !== null) {
                throw new DemoDeletionRefused;
            }
        });

        Event::listen('eloquent.updating: '.User::class, function (User $user): void {
            if (config('demo.enabled') && request()->route() !== null
                && in_array($user->getOriginal('email'), config('demo.accounts'), true)
                && $user->isDirty(['email', 'password', 'two_factor_secret', 'two_factor_confirmed_at', 'account_status', 'password_change_required_at'])) {
                throw new DemoAccountLocked;
            }
        });

        // A refused change in a Livewire action says why in the status
        // display, where the action's own message would have appeared.
        on('exception', function (mixed $component, Throwable $exception, callable $stopPropagation): void {
            if ($exception instanceof DemoChangeRefused && $component instanceof Component) {
                $component->dispatch('status-message', type: 'danger', message: $exception->getMessage());
                $stopPropagation();
            }
        });
    }

    /**
     * Reject years outside the database range even when PHP accepts them as valid dates.
     */
    private function keepDatesInsideTheDatabase(): void
    {
        Validator::resolver(fn (Translator $translator, array $data, array $rules, array $messages, array $attributes): BaseValidator => new class($translator, $data, $rules, $messages, $attributes) extends BaseValidator
        {
            /**
             * @param  string  $attribute
             * @param  mixed  $value
             */
            public function validateDate($attribute, $value): bool
            {
                if (!parent::validateDate($attribute, $value)) {
                    return false;
                }

                if ($value instanceof DateTimeInterface) {
                    $year = (int) $value->format('Y');
                } elseif (preg_match('/^\s*(\d+)-\d{1,2}-\d{1,2}(?!\d)/', (string) $value, $matches) === 1) {
                    // date_parse() reads 20266-09-02 as 2006 at 20:26, so the
                    // year the person typed is read directly.
                    $year = (int) $matches[1];
                } else {
                    $year = date_parse((string) $value)['year'];
                }

                return is_int($year) && $year >= 1000 && $year <= 9999;
            }
        });
    }

    /**
     * Recheck account, feature, and campus access on Livewire requests from existing tabs.
     */
    private function keepLivewireInsideItsSchool(): void
    {
        Livewire::addPersistentMiddleware([
            EnsureAccountIsActive::class,
            EnsureFeatureIsEnabled::class,
            RequireActiveSchool::class,
        ]);

        on('dehydrate', function (Component $component, ComponentContext $context): void {
            $context->addMemo('school', current_school_id());
        });

        on('hydrate', function (Component $component, array $memo): void {
            abort_if(
                array_key_exists('school', $memo) && $memo['school'] !== current_school_id(),
                409,
                'You switched school in another tab. Reload this page to work in the school you chose.',
            );
        });
    }

    /**
     * Rebuild the blade-icons manifest with glob when the iterator scan is incomplete.
     */
    private function ensureLucideIconManifest(): void
    {
        $iconsPath = realpath(base_path('vendor/mallardduck/blade-lucide-icons/resources/svg/icons'));
        $labPath = realpath(base_path('vendor/mallardduck/blade-lucide-icons/resources/svg/lab'));

        if ($iconsPath === false) {
            return;
        }

        $manifestPath = $this->app->bootstrapPath('cache/blade-icons.php');

        if (is_file($manifestPath)) {
            /** @var array<string, array<string, list<string>>> $existing */
            $existing = require $manifestPath;
            $known = [];

            foreach ($existing['lucide'] ?? [] as $icons) {
                foreach ($icons as $icon) {
                    $known[$icon] = true;
                }
            }

            if (isset($known['chevron-down']) && isset($known['a-arrow-down'])) {
                return;
            }
        }

        $cacheDir = dirname($manifestPath);

        if (!is_dir($cacheDir) && !mkdir($cacheDir, 0755, true) && !is_dir($cacheDir)) {
            return;
        }

        $icons = array_map(
            static fn (string $file): string => basename($file, '.svg'),
            glob($iconsPath.DIRECTORY_SEPARATOR.'*.svg') ?: [],
        );
        sort($icons);

        $labIcons = [];

        if ($labPath !== false) {
            $labIcons = array_map(
                static fn (string $file): string => basename($file, '.svg'),
                glob($labPath.DIRECTORY_SEPARATOR.'*.svg') ?: [],
            );
            sort($labIcons);
        }

        $manifest = [
            'lucide' => [$iconsPath => $icons],
        ];

        if ($labPath !== false) {
            $manifest['lucide-lab'] = [$labPath => $labIcons];
        }

        file_put_contents(
            $manifestPath,
            '<?php return '.var_export($manifest, true).';'.PHP_EOL,
        );
    }
}
