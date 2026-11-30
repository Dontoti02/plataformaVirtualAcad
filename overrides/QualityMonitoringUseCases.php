<?php

namespace Modules\Tenant\Modules\Classroom\UseCases;

use Exception;
use Illuminate\Http\Request;
use Modules\Shared\Utils\Response;
use Modules\Tenant\Modules\Classroom\Repositories\QualityMonitoringRepository;

class QualityMonitoringUseCases
{
    public static function filters()
    {
        try {
            $result = QualityMonitoringRepository::filters();
            return Response::success($result);
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function list(Request $request)
    {
        try {
            $result = QualityMonitoringRepository::list($request);
            return Response::success($result);
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function classroomDetail(int $id, Request $request)
    {
        try {
            $result = QualityMonitoringRepository::classroomDetail($id, $request);
            return Response::success($result);
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function classroomAttendance(int $id, Request $request)
    {
        try {
            $result = QualityMonitoringRepository::classroomAttendance($id, $request);
            return Response::success($result);
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function exportDaily(Request $request)
    {
        try {
            return QualityMonitoringRepository::exportDaily($request);
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }
}
