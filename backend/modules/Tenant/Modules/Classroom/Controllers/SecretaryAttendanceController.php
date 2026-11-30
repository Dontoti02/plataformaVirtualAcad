<?php

namespace Modules\Tenant\Modules\Classroom\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Tenant\Modules\Classroom\UseCases\SecretaryAttendanceUseCases;

class SecretaryAttendanceController extends Controller
{
    public function filters()
    {
        return SecretaryAttendanceUseCases::filters();
    }

    public function list(Request $request)
    {
        return SecretaryAttendanceUseCases::list($request);
    }

    public function classroomDetail(int $id, Request $request)
    {
        return SecretaryAttendanceUseCases::classroomDetail($id, $request);
    }

    public function exportProgram(string $type, Request $request)
    {
        return SecretaryAttendanceUseCases::exportProgram($type, $request);
    }

    public function listStudents(Request $request)
    {
        return SecretaryAttendanceUseCases::listStudents($request);
    }

    public function studentAttendance(Request $request)
    {
        return SecretaryAttendanceUseCases::studentAttendance($request);
    }
}
