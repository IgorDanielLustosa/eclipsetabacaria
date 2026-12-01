<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    use Auditable, HasFactory, HasUuids;

    public const AUDIT_MODULE = 'messages';

    protected $fillable = ['name', 'email', 'phone', 'message'];

    protected function casts(): array
    {
        return ['read' => 'boolean'];
    }
}
