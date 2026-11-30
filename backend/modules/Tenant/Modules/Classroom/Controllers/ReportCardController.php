<?php

namespace Modules\Tenant\Modules\Classroom\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tenant\Modules\Classroom\UseCases\ReportCardUseCases;

class ReportCardController extends Controller
{
    public function filters()
    {
        return ReportCardUseCases::filters();
    }

    public function listStudents(Request $request)
    {
        return ReportCardUseCases::listStudents($request);
    }

    public function get(Request $request)
    {
        return ReportCardUseCases::get($request);
    }
}
