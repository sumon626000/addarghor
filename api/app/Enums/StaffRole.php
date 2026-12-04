<?php

namespace App\Enums;

enum StaffRole: string
{
    case Member = 'member';
    case Moderator = 'moderator';
    case Admin = 'admin';
    case SuperAdmin = 'super_admin';
}
