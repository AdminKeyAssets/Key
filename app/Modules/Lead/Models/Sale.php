<?php

namespace App\Modules\Lead\Models;

use App\Modules\Admin\Models\User\Admin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $fillable = [
        'project',
        'investor',
        'type',
        'size',
        'price',
        'currency',
        'total_price',
        'agreement_status',
        'agreement_date',
        'down_payment',
        'period',
        'marketing_channel',
        'commission',
        'complete',
        'attachment',
        'admin_id'
    ];

    public function scopeOwnedBy(Builder $query, Admin $user): Builder
    {
        return $user->hasRole('administrator') ? $query : $query->where($query->qualifyColumn('admin_id'), $user->id);
    }
}
