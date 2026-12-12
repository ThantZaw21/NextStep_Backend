<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserManagement;

class UserController extends Controller
{
    public function __construct(UserManagement $userManagement)
    {
        parent::__construct($userManagement);
    }
}
