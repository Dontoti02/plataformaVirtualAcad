<?php

namespace Modules\Tenant\Modules\Classroom\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tenant\Modules\Classroom\UseCases\DpiReportUseCases;

class DpiReportController extends Controller
{
    public function filters(Request $request)
    {
        return DpiReportUseCases::filters($request);
    }

    public function list(Request $request)
    {
        return DpiReportUseCases::list($request);
    }
}
