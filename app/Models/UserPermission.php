<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Exceção individual: concede (grant) ou revoga (revoke) uma permissão para um usuário. */
class UserPermission extends Model
{
    protected $fillable = ['user_id', 'permission_id', 'store_id', 'effect'];

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class);
    }
}
