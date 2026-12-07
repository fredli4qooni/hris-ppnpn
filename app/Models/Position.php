<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'default_start_time',
        'default_end_time',
        'is_overnight',
        'tl_group',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_overnight' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Position codes representing rotating security guard (Satpam) shifts.
     *
     * @var list<string>
     */
    public const SECURITY_CODES = [
        'SECURITY_DAY',
        'SECURITY_NIGHT',
    ];

    /**
     * Employees assigned to this position.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Determine whether this position represents a Satpam (security guard) role.
     */
    public function isSecurity(): bool
    {
        return in_array($this->code, self::SECURITY_CODES, true);
    }

    /**
     * Display label for employee master data (collapses rotating security shifts into "Satpam").
     */
    public function getMasterDisplayName(): string
    {
        if ($this->isSecurity()) {
            return 'Satpam';
        }

        return (string) $this->name;
    }

    /**
     * Position select options for Employee Data (collapses Satpam Pagi/Malam into a single "Satpam" option).
     *
     * @return array<int, string>
     */
    public static function employeeMasterOptions(): array
    {
        $positions = self::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $options = [];
        $securityAdded = false;

        $canonicalSecurityId = self::query()
            ->where('code', 'SECURITY_DAY')
            ->value('id');

        foreach ($positions as $position) {
            if ($position->isSecurity()) {
                if (! $securityAdded) {
                    $options[(int) ($canonicalSecurityId ?? $position->id)] = 'Satpam';
                    $securityAdded = true;
                }

                continue;
            }

            $options[(int) $position->id] = (string) $position->name;
        }

        asort($options);

        return $options;
    }

    /**
     * Normalize any rotating security shift position ID to the canonical Satpam master position ID.
     */
    public static function canonicalEmployeePositionId(?int $positionId): ?int
    {
        if ($positionId === null) {
            return null;
        }

        $position = self::query()->find($positionId);
        if (! $position || ! $position->isSecurity()) {
            return $positionId;
        }

        $canonicalId = self::query()
            ->where('code', 'SECURITY_DAY')
            ->value('id');

        return $canonicalId !== null ? (int) $canonicalId : $positionId;
    }
}
