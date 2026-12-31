<?php

namespace App\Models\Concerns;

use LogicException;

/** A financial record: once written it is never changed or deleted (the database refuses too). */
trait PermanentRecord
{
    protected static function bootPermanentRecord(): void
    {
        static::updating(function (): never {
            throw new LogicException('Ledger records are permanent and cannot be changed.');
        });

        static::deleting(function (): never {
            throw new LogicException('Ledger records are permanent and cannot be deleted.');
        });
    }
}
