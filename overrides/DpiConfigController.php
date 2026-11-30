<?php

namespace Modules\Tenant\Modules\Classroom\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tenant\Modules\Classroom\UseCases\DpiConfigUseCases;

class DpiConfigController extends Controller
{
    public function index(Request $request)
    {
        return DpiConfigUseCases::index($request);
    }

    public function savePrograms(Request $request)
    {
        return DpiConfigUseCases::savePrograms($request);
    }

    public function saveClassrooms(Request $request)
    {
        return DpiConfigUseCases::saveClassrooms($request);
    }
}
