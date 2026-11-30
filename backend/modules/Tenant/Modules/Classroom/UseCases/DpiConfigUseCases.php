<?php

namespace Modules\Tenant\Modules\Classroom\UseCases;

use Exception;
use Illuminate\Http\Request;
use Modules\Shared\Utils\Response;
use Modules\Tenant\Modules\Classroom\Repositories\DpiConfigRepository;

class DpiConfigUseCases
{
    public static function index(Request $request)
    {
        try {
            return Response::success(DpiConfigRepository::index($request));
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function savePrograms(Request $request)
    {
        try {
            return Response::success(null, DpiConfigRepository::savePrograms($request));
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }

    public static function saveClassrooms(Request $request)
    {
        try {
            $res = DpiConfigRepository::saveClassrooms($request);
            return Response::success($res, $res['message']);
        } catch (Exception $e) {
            return Response::error($e->getMessage());
        }
    }
}
