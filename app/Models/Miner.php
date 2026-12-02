<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Miner extends Model
{
    protected $fillable = ['name', 'ip_address', 'pool_url', 'worker_name'];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'pool_version' => 'integer'];
    }

    /** @return HasMany<MinerPoolChange, $this> */
    public function poolChanges(): HasMany
    {
        return $this->hasMany(MinerPoolChange::class);
    }
}
