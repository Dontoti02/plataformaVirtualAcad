<?php

namespace Modules\Tenant\Modules\Classroom\Helpers;

use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Validator;

class AssistanceHelper
{
    public static function validateListRequest($request, $is_teacher)
    {
        if ($is_teacher && $request->boolean('summary')) {
            self::validateAttendanceConsolidatedRequest($request);
            return;
        }

        if ($is_teacher && $request->input('action') === 'sessions') {
            $validator = Validator::make($request->all(), [
                "classroom_id" => "required|numeric|exists:classroom,id",
            ]);
            if ($validator->fails()) {
                throw new Exception($validator->errors()->first());
            }
            return;
        }

        if ($is_teacher && $request->input('action') === 'link_session') {
            self::validateLinkSessionRequest($request);
            return;
        }

        if ($is_teacher && $request->input('action') === 'mark_all') {
            self::validateMarkAllRequest($request);
            return;
        }

        $required = $is_teacher ? "required" : "nullable";

        $validator = Validator::make($request->all(), [
            "classroom_id"  => "required|numeric|exists:classroom,id",
            "date"          => "$required|date|date_format:Y-m-d",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateLinkSessionRequest($request)
    {
        $validator = Validator::make($request->all(), [
            "classroom_id"         => "required|numeric|exists:classroom,id",
            "date"                 => "required|date|date_format:Y-m-d",
            "content_group_id"     => "nullable|integer|exists:content_group,id",
            "session_name"         => "nullable|string|max:255",
            "create_content_group" => "nullable|boolean",
            "unlink"               => "nullable|boolean",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateMarkAllRequest($request)
    {
        $validator = Validator::make($request->all(), [
            "classroom_id" => "required|numeric|exists:classroom,id",
            "date"         => "required|date|date_format:Y-m-d",
            "status"       => "nullable|string|in:attended,absence",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateRequest($request)
    {
        $today = Carbon::now('America/Lima')->format('Y-m-d');

        $validator = Validator::make($request->all(), [
            "classroom_id"         => "required|numeric|exists:classroom,id",
            "date"                 => "required|date|date_format:Y-m-d|before_or_equal:$today",
            "content_group_id"     => "nullable|integer|exists:content_group,id",
            "session_name"         => "nullable|string|max:255",
            "create_content_group" => "nullable|boolean",
            "unlink"               => "nullable|boolean",
        ], [
            "date.before_or_equal" => "No se pueden registrar asistencias en fechas futuras.",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateMarkRequest($request)
    {
        $validator = Validator::make($request->all(), [
            "status"    => "required|string|in:attended,absence,late",
            "reason"    => "nullable|string",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateAbsencesPerDayRequest($request)
    {
        $validator = Validator::make($request->all(), [
            "classroom_id"  => "required|numeric|exists:classroom,id",
            "date"          => "required|date|date_format:Y-m-d",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateAttendanceConsolidatedRequest($request)
    {
        $rules = [
            "classroom_id"  => "required|numeric|exists:classroom,id",
            "start_date"    => "nullable|date|date_format:Y-m-d",
            "end_date"      => "nullable|date|date_format:Y-m-d",
        ];

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $rules["end_date"] .= "|after_or_equal:start_date";
        }

        $validator = Validator::make($request->all(), $rules, [
            'start_date.date'           => 'La fecha de inicio no es válida',
            'start_date.date_format'    => 'La fecha de inicio debe tener el formato YYYY-MM-DD',
            'end_date.date'             => 'La fecha fin no es válida',
            'end_date.date_format'      => 'La fecha fin debe tener el formato YYYY-MM-DD',
            'end_date.after_or_equal'   => 'La fecha fin debe ser mayor o igual a la fecha de inicio',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateDeleteMultipleRequest($request)
    {
        $validator = Validator::make($request->all(), [
            "classroom_id" => "required|numeric|exists:classroom,id",
            "date" => "required|date|date_format:Y-m-d",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }
}
