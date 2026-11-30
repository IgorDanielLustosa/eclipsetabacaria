<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    use HasFactory, HasUuids, LogsAdminActivity;

    protected $fillable = ['name', 'email', 'phone', 'message'];

    /** Mensagens são criadas por visitantes; audita-se apenas a gestão. */
    protected static function auditedEvents(): array
    {
        return ['updated', 'deleted'];
    }

    protected function casts(): array
    {
        return ['read' => 'boolean'];
    }
}
