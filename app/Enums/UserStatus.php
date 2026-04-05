<?php

// C:\Users\acer\Herd\fyp_project\app\Enums\UserStatus.php

namespace App\Enums;

enum UserStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
}
