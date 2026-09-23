<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class VaultItem extends Model
{
    use HasUuids;
    protected $fillable = ['vault_id', 'title', 'content'];
    public function vault() { return $this->belongsTo(Vault::class); }
}
