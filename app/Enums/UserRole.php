<?php

// C:\Users\acer\Herd\fyp_project\app\Enums\UserRole.php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Alumni = 'alumni';
    case Employer = 'employer';
    case Admin = 'admin';
}
