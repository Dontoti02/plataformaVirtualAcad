<?php

namespace Modules\Tenant\Modules\Management\Helpers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HistoryHelper
{
    public static function validateListStudentsRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'study_program_id' => 'nullable|numeric|exists:study_program,id',
            'search'           => 'nullable|string|max:120',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateListRequest(Request $request, $is_student)
    {
        $required = $is_student ? 'nullable' : 'required';

        $validator = Validator::make($request->all(), [
            'person_id'        => "$required|numeric|exists:person,id",
            'study_program_id' => 'nullable|numeric|exists:study_program,id',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }
}
