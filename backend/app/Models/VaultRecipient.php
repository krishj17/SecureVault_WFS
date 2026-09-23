<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VaultRecipient extends Model
{
    public $timestamps = false;
    protected $fillable = ['vault_id', 'email', 'created_at'];
    protected function casts(): array { return ['created_at' => 'datetime']; }
}
