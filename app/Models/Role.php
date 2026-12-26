<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    private const IMPLIED_PERMISSIONS = [
        'orders.view' => ['orders.manage'],
        'hotel.view' => ['hotel.manage'],
        'products.view' => ['products.manage'],
    ];

    protected $fillable = ['nom', 'label', 'permissions_configured'];

    protected $casts = ['permissions_configured' => 'boolean'];

    private ?\Illuminate\Support\Collection $permissionNames = null;

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->nom === 'admin') {
            return true;
        }

        if ($this->permissions_configured) {
            $this->permissionNames ??= $this->relationLoaded('permissions')
                ? $this->permissions->pluck('name')
                : $this->permissions()->pluck('name');

            if ($this->permissionNames->contains($permission)) {
                return true;
            }

            return collect(self::IMPLIED_PERMISSIONS[$permission] ?? [])
                ->contains(fn ($impliedPermission) => $this->permissionNames->contains($impliedPermission));
        }

        return in_array($permission, self::defaultPermissions()[$this->nom] ?? [], true);
    }

    private static function defaultPermissions(): array
    {
        return [
            'caissier' => [
                'hotel.view', 'hotel.manage', 'hotel.housekeeping', 'rooms.manage',
                'catalogue.manage', 'products.view', 'products.manage', 'reports.view',
                'stocks.manage', 'magasin.manage', 'tables.manage',
                'orders.view', 'cash.manage',
            ],
            'serveur' => ['tables.manage', 'orders.view', 'orders.manage'],
            'cuisinier' => ['kitchen.manage'],
            'receptionniste' => ['hotel.view', 'hotel.manage', 'hotel.housekeeping'],
            'entretien' => ['hotel.housekeeping'],
        ];
    }
}
