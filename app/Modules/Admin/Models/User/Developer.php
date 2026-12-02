<?php

namespace App\Modules\Admin\Models\User;

use App\Modules\Admin\Models\DeveloperAgreement;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\DeveloperAsset;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;

class Developer extends Authenticatable
{
    protected $fillable = [
        'name',              // Developer Name
        'id_code',           // ID Code
        'representative',    // Representative name
        'tel',               // Telephone
        'representative_position', // Representative Position
        'service_agreement', // Service Agreement file path
        'logo',              // Logo file path
        'stamp',             // Stamp file path
        'signature',         // Signature file path
        'username',          // Username for login
        'password',          // Password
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
        return $this->hasMany(DeveloperAsset::class);
    }

    public function agreements()
    {
        return $this->hasMany(DeveloperAgreement::class);
    }
}
