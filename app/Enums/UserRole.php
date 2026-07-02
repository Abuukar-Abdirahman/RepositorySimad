<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case RECTOR = 'rector';
    case FACULTY = 'faculty';
    case HEAD = 'head';
    case STUDENT = 'student';
}
