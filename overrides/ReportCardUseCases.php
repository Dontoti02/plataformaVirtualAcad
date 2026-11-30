<?php

namespace Modules\Tenant\Modules\Classroom\UseCases;

use Exception;
use Illuminate\Http\Request;
use Modules\Shared\Utils\Response;
use Modules\Tenant\Modules\Classroom\Repositories\ReportCardRepository;

class ReportCardUseCases
{
    public static function filters()
    {
        try {
            return Response::success(ReportCardRepository::filters());
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function listStudents(Request $request)
    {
        try {
            return Response::success(ReportCardRepository::listStudents($request));
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function get(Request $request)
    {
        try {
            return Response::success(ReportCardRepository::get($request));
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }
}
