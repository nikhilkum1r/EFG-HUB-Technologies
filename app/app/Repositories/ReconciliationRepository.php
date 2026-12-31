<?php

namespace App\Repositories;

use App\Models\Reconciliation;

class ReconciliationRepository extends Repository
{
    public static function model(): string
    {
        return Reconciliation::class;
    }
}
