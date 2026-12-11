<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // $this->authorize(): toda ação confere a Policy no backend (RN-003)
    use AuthorizesRequests;
}
