<?php

namespace Modules\Tenant\Modules\Classroom\UseCases;

use Exception;
use Illuminate\Http\Request;
use Modules\Shared\Utils\Response;
use Modules\Tenant\Modules\Classroom\Repositories\SecretaryAttendanceRepository;

class SecretaryAttendanceUseCases
{
    public static function filters()
    {
        try {
            return Response::success(SecretaryAttendanceRepository::filters());
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function list(Request $request)
    {
        try {
            return Response::success(SecretaryAttendanceRepository::list($request));
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function classroomDetail(int $classroomId, Request $request)
    {
        try {
            return Response::success(SecretaryAttendanceRepository::classroomDetail($classroomId, $request));
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function exportProgram(string $type, Request $request)
    {
        try {
            [$binary, $mime, $filename] = SecretaryAttendanceRepository::exportProgramZip($type, $request);
            return Response::file($binary, $mime, $filename);
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function listStudents(Request $request)
    {
        try {
            return Response::success(SecretaryAttendanceRepository::listStudents($request));
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function studentAttendance(Request $request)
    {
        try {
            return Response::success(SecretaryAttendanceRepository::studentAttendance($request));
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }
}
