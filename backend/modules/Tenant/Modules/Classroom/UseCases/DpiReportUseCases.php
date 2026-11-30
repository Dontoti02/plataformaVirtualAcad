<?php

namespace Modules\Tenant\Modules\Classroom\UseCases;

use Exception;
use Illuminate\Http\Request;
use Modules\Shared\Utils\Response;
use Modules\Tenant\Modules\Classroom\Repositories\DpiReportRepository;

class DpiReportUseCases
{
    public static function filters(Request $request)
    {
        try {
            return Response::success(DpiReportRepository::filters($request));
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function list(Request $request)
    {
        try {
            return Response::success(DpiReportRepository::list($request));
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }
}
