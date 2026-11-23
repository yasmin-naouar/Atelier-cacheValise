<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Accounting records are cancelled, never deleted.
 */
trait CannotBeDeleted
{
    protected static function bootCannotBeDeleted(): void
    {
        static::deleting(fn () => throw new LogicException(static::class.' cannot be deleted, only cancelled.'));
    }
}
