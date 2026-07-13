<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DiningTable extends Model
{
    protected $fillable = ['number', 'label', 'token', 'is_active'];

    protected static function booted(): void
    {
        static::creating(function (DiningTable $t) {
            $t->token ??= (string) Str::uuid();
            $t->label ??= 'Meja ' . $t->number;
        });
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }
}
