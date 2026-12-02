<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MinerPoolChange extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'old_pool_url', 'new_pool_url', 'request_ip', 'changed_at'];

    protected function casts(): array
    {
        return ['changed_at' => 'immutable_datetime'];
    }
}
