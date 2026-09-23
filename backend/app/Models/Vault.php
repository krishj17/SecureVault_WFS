<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Vault extends Model
{
    use HasUuids;

    protected $fillable = ['owner_id', 'name', 'check_in_interval', 'grace_period', 'status', 'last_active_at', 'next_check_at', 'grace_period_ends_at', 'token_hash', 'released_at'];

    protected function casts(): array
    {
        return ['check_in_interval' => 'decimal:2', 'grace_period' => 'decimal:2', 'last_active_at' => 'datetime', 'next_check_at' => 'datetime', 'grace_period_ends_at' => 'datetime', 'released_at' => 'datetime'];
    }

    public function owner() { return $this->belongsTo(User::class, 'owner_id'); }
    public function recipients() { return $this->hasMany(VaultRecipient::class); }
    public function items() { return $this->hasMany(VaultItem::class); }
}
