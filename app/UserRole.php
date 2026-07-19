<?php

namespace App;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case RadioManager = 'radio_manager';
    case Editor = 'editor';
    case User = 'user';
}
