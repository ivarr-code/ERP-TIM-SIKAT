<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin' => 'Admin / Head Office',
        'purchasing' => 'Purchasing (MM)',
        'manager' => 'Approver / Manager (MM)',
        'warehouse' => 'Gudang Pusat (MM)',
        'sales' => 'Sales & Cabang (SD)',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'location_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }

    public function hasRole(string|array $roles): bool
    {
        if ($this->role === 'admin') {
            return true;
        }
        $roles = (array) $roles;

        return in_array($this->role, $roles, true);
    }

    public function canApprove(): bool
    {
        return in_array($this->role, ['admin', 'manager'], true);
    }

    public function canAccessModule(string $module): bool
    {
        return match ($module) {
            'mm_master', 'mm_stock' => true,
            'mm_pr_create' => in_array($this->role, ['admin', 'purchasing', 'manager', 'warehouse', 'sales'], true),
            'mm_approve' => in_array($this->role, ['admin', 'manager'], true),
            'mm_po', 'mm_miro' => in_array($this->role, ['admin', 'purchasing', 'manager'], true),
            'mm_migo', 'mm_opname', 'mm_sto' => in_array($this->role, ['admin', 'warehouse', 'manager', 'purchasing', 'sales'], true),
            'sd_master', 'sd_order', 'sd_billing' => in_array($this->role, ['admin', 'sales', 'manager'], true),
            'sd_pricing' => in_array($this->role, ['admin', 'manager', 'sales'], true),
            'sd_delivery' => in_array($this->role, ['admin', 'warehouse', 'sales', 'manager'], true),
            default => $this->role === 'admin',
        };
    }
}
