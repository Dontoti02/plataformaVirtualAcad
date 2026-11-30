<?php

namespace Modules\Tenant\Modules\Classroom\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tenant\Modules\Classroom\UseCases\QualityMonitoringUseCases;

class QualityMonitoringController extends Controller
{
    public function filters()
    {
        return QualityMonitoringUseCases::filters();
    }

    public function list(Request $request)
    {
        return QualityMonitoringUseCases::list($request);
    }

    public function classroomDetail(int $id, Request $request)
    {
        return QualityMonitoringUseCases::classroomDetail($id, $request);
    }

    public function classroomAttendance(int $id, Request $request)
    {
        return QualityMonitoringUseCases::classroomAttendance($id, $request);
    }

    public function exportDaily(Request $request)
    {
        return QualityMonitoringUseCases::exportDaily($request);
    }
}
