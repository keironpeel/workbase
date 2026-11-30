<?php

namespace App\Enums;

enum OrganisationRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Employee = 'employee';
}
