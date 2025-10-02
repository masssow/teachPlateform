<?php

namespace App\Enum;

enum UserType: string
{
    case TEACHER = 'teacher';
    case STUDENT = 'student';
    case PARENT = 'parent';
    case ADMIN = 'admin';
}
