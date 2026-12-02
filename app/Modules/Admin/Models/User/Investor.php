<?php

namespace App\Modules\Admin\Models\User;

use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\Comment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;


class Investor  extends Authenticatable
{
    protected $fillable = [
        'email',
        'password',
        'prefix',
        'phone',
        'name',
        'surname',
        'full_name',
        'pid',
        'citizenship',
        'address',
        'profile_picture',
        'passport',
        'admin_id',
        'is_demo',
        'is_archived',
        'service_agreement',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    // 'hashed' leaves an already-hashed value alone, so the login rehash cannot double-hash it
    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function assets()
    {
        return $this->belongsToMany(Asset::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
    
    /**
     * Set the name attribute and update full_name
     *
     * @param string $value
     * @return void
     */
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        $this->updateFullName();
    }

    /**
     * Set the surname attribute and update full_name
     *
     * @param string $value
     * @return void
     */
    public function setSurnameAttribute($value)
    {
        $this->attributes['surname'] = $value;
        $this->updateFullName();
    }

    /**
     * Set the full_name attribute and update name and surname
     *
     * @param string $value
     * @return void
     */
    public function setFullNameAttribute($value)
    {
        $this->attributes['full_name'] = $value;
        
        // Split the full name into name and surname
        $parts = explode(' ', $value, 2);
        $this->attributes['name'] = $parts[0];
        $this->attributes['surname'] = $parts[1] ?? '';
    }

    /**
     * Update full_name based on name and surname
     *
     * @return void
     */
    protected function updateFullName()
    {
        if (isset($this->attributes['name']) || isset($this->attributes['surname'])) {
            $name = $this->attributes['name'] ?? '';
            $surname = $this->attributes['surname'] ?? '';
            $this->attributes['full_name'] = trim("$name $surname");
        }
    }

    /**
     * Filter by number of assets: "n", "min-max" or "n-" (n or more).
     */
    public function scopeWhereAssetCount(Builder $query, string $filter): Builder
    {
        $query->withCount('assets');

        if (preg_match('/^(\d+)-(\d+)$/', $filter, $m)) {
            return $query->having('assets_count', '>=', (int) $m[1])->having('assets_count', '<=', (int) $m[2]);
        }
        if (preg_match('/^(\d+)-$/', $filter, $m)) {
            return $query->having('assets_count', '>=', (int) $m[1]);
        }
        if (preg_match('/^\d+$/', $filter)) {
            return $query->having('assets_count', '=', (int) $filter);
        }

        return $query;
    }

    public function scopeVisibleTo(Builder $query, int $adminId): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where($q->qualifyColumn('admin_id'), $adminId)
            ->orWhereHas('assets', fn (Builder $a) => $a->where('assets.manager_id', $adminId)));
    }
}
