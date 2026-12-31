<?php

namespace App\Repositories;

use App\Models\DepositDeclaration;

class DepositDeclarationRepository extends Repository
{
    public static function model(): string
    {
        return DepositDeclaration::class;
    }
}
