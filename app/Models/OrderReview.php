<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class OrderReview extends Model
{
    use Auditable;

    public const AUDIT_MODULE = 'orders';

    protected $fillable = ['rating', 'comment'];
}
