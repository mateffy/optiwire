<?php

namespace Workbench\App\Models\Docs;

/**
 * The docs examples share the demo's tasks table. Each model only sees (and
 * creates) rows in its own bucket, so the example code reads like an app's.
 */
trait InBucket
{
    protected static function bootInBucket(): void
    {
        static::addGlobalScope('bucket', fn ($query) => $query->where('bucket', static::bucket()));
        static::creating(fn ($model) => $model->bucket = static::bucket());
    }

    public static function bucket(): string
    {
        return 'docs-'.class_basename(static::class);
    }
}
