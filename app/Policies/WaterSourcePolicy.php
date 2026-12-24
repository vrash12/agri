<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesMunicipalityRecords;

/**
 * Same rights as the machinery inventory: municipal staff/head and provincial
 * agriculture staff (with an authorized municipality) write; oversight roles
 * view; veterinary, evaluator and visitor accounts are denied.
 */
class WaterSourcePolicy
{
    use AuthorizesMunicipalityRecords;
}
