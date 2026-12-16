<?php

namespace App\Models;

use App\Casts\AppBrandingCast;
use App\Enums\AccountStatus;
use App\Enums\OperatingEntityStatus;
use App\Enums\OrganizationMembershipStatus;
use App\Enums\OrganizationPermission;
use App\Enums\SubscriptionStatus;
use App\Support\AppBranding;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'code',
        'slug',
        'address',
        'email',
        'phone',
        'app_branding',
        'subscription_status',
        'trial_ends_at',
        'plan_code',
        'max_campuses',
        'max_children',
        'timezone',
        'gstin',
    ];

    protected static function booted(): void
    {
        static::creating(function (Organization $organization): void {
            $organization->public_id ??= (string) Str::ulid();
            $organization->subscription_status ??= SubscriptionStatus::Active;
            $organization->timezone ??= 'Asia/Kolkata';
            $organization->slug ??= static::uniqueSlugFrom($organization->name, $organization->code);
            $organization->app_branding ??= AppBranding::defaults($organization->name);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subscription_status' => SubscriptionStatus::class,
            'trial_ends_at' => 'datetime',
            'app_branding' => AppBrandingCast::class,
            'max_campuses' => 'integer',
            'max_children' => 'integer',
        ];
    }

    /**
     * Check whether people at this organization may use Bodhini.
     */
    public function isOperable(): bool
    {
        return $this->subscription_status->allowsAccess();
    }

    /**
     * Branding for the shared mobile app and optional store builds.
     */
    public function branding(): AppBranding
    {
        $branding = $this->app_branding;

        return $branding instanceof AppBranding
            ? $branding
            : AppBranding::fromArray(null, $this->name);
    }

    /**
     * Check whether another campus may be opened under this plan.
     */
    public function canAddCampus(): bool
    {
        if ($this->max_campuses === null) {
            return true;
        }

        return $this->schools()->count() < $this->max_campuses;
    }

    /**
     * Build a unique URL slug from a name or code.
     */
    public static function uniqueSlugFrom(?string $name, ?string $code = null, ?int $ignoreId = null): string
    {
        $base = Str::slug((string) ($code ?: $name)) ?: 'org';
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * Get the legal operating entities under this brand.
     *
     * @return HasMany<OperatingEntity, $this>
     */
    public function operatingEntities(): HasMany
    {
        return $this->hasMany(OperatingEntity::class);
    }

    /**
     * Get the default (first active) operating entity for owned-chain UX.
     */
    public function primaryOperatingEntity(): ?OperatingEntity
    {
        return $this->operatingEntities()
            ->where('status', OperatingEntityStatus::Active->value)
            ->orderBy('id')
            ->first();
    }

    /**
     * Get the campuses owned by this organization.
     *
     * @return HasMany<School, $this>
     */
    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }

    /**
     * Get the offering rows for this organization.
     *
     * @return HasMany<OrganizationOffering, $this>
     */
    public function offerings(): HasMany
    {
        return $this->hasMany(OrganizationOffering::class);
    }

    /**
     * @return HasMany<TenantWhatsappChannel, $this>
     */
    public function whatsappChannels(): HasMany
    {
        return $this->hasMany(TenantWhatsappChannel::class);
    }

    /**
     * Get the web addresses this organization answers on.
     *
     * @return HasMany<SchoolDomain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(SchoolDomain::class);
    }

    /**
     * Get the purses this organization has set up.
     *
     * @return HasMany<BillingGroup, $this>
     */
    public function billingGroups(): HasMany
    {
        return $this->hasMany(BillingGroup::class);
    }

    /**
     * Get the calendar templates this organization defines.
     *
     * @return HasMany<CalendarTemplate, $this>
     */
    public function calendarTemplates(): HasMany
    {
        return $this->hasMany(CalendarTemplate::class);
    }

    /**
     * Get append-only subscription history for this organization.
     *
     * @return HasMany<OrganizationSubscriptionEvent, $this>
     */
    public function subscriptionEvents(): HasMany
    {
        return $this->hasMany(OrganizationSubscriptionEvent::class);
    }

    /**
     * Get the template a campus follows when it has not chosen one.
     */
    public function defaultCalendarTemplate(): ?CalendarTemplate
    {
        return $this->calendarTemplates()->where('is_default', true)->first();
    }

    /**
     * Get organization administration records.
     *
     * @return HasMany<OrganizationMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    /**
     * Preserve another active account with authority to manage organization members.
     * Suspended and archived accounts do not count.
     */
    public function hasAnotherMemberManager(User $except): bool
    {
        return $this->memberships()
            ->active()
            ->where('user_id', '!=', $except->id)
            ->whereIn('user_id', User::query()->whereNotIn('account_status', [AccountStatus::Suspended, AccountStatus::Archived])->select('id'))
            ->get()
            ->contains(fn (OrganizationMembership $membership): bool => $membership->grants(OrganizationPermission::ManageMembers));
    }

    /**
     * Get people with active scope in this organization.
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_memberships')
            ->withPivot(['status', 'joined_at', 'ended_at'])
            ->wherePivot('status', OrganizationMembershipStatus::Active->value)
            ->withTimestamps();
    }
}
