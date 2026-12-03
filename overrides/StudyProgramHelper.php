<?php

namespace Modules\Tenant\Modules\Management\Helpers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Tenant\Modules\Management\Models\StudyProgram;

class StudyProgramHelper
{
    public static function list()
    {
        return StudyProgram::select(
            'id',
            'name',
            'plan_units_count',
            'theoretical_credits',
            'practical_credits',
            'total_credits'
        )
            ->orderBy('name', 'asc')
            ->get();
    }

    public static function validateListRequest(Request $request, $is_student)
    {
        $required = $is_student ? 'nullable' : 'required';

        $validator = Validator::make($request->all(), [
            'study_program_id' => "$required|numeric|exists:study_program,id",
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateProgressRequest(Request $request, bool $isStudent)
    {
        $required = $isStudent ? 'nullable' : 'required';

        $validator = Validator::make($request->all(), [
            'person_id'                => "$required|integer|exists:person,id",
            'study_program_id'         => 'nullable|integer|exists:study_program,id',
            'include_all_plan_courses' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }
}
