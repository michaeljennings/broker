<?php

namespace Michaeljennings\Broker\Tests\Fixtures;

use Illuminate\Database\Eloquent\SoftDeletes;

class SoftDeletingCacheableModel extends CacheableModel
{
    use SoftDeletes;

    public $timestamps = false;

    protected static function booted(): void
    {
        static::creating(static function (self $model): void {
            $model->name ??= 'Default name';
        });
    }
}
