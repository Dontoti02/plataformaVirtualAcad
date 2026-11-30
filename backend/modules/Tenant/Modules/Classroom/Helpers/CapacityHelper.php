<?php

namespace Modules\Tenant\Modules\Classroom\Helpers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CapacityHelper
{
    public static function validateCreateOrUpdateRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'classroom_id' => 'required|integer|exists:classroom,id',
            'name' => 'required|string',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateCreateOrUpdateIndicatorRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'capacity_id' => 'required|integer|exists:capacity,id',
            'name' => 'required|string',
        ]);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public static function validateSaveRequest(Request $request, bool $isUpdate = false)
    {
        $rules = [
            'classroom_id' => 'required|integer|exists:classroom,id',
            'name' => 'required|string',
            'indicators' => 'required|array|min:1',
            'indicators.*.name' => 'required|string',
            'indicators.*.order' => 'nullable|integer|min:1',
            'indicators.*.grade_fields' => 'nullable|array|max:20',
            'indicators.*.grade_fields.*.label' => 'required|string|max:100',
            'indicators.*.grade_fields.*.order' => 'nullable|integer|min:1',
        ];

        if ($isUpdate) {
            $rules['indicators.*.id'] = 'nullable|integer|exists:indicator,id';
            $rules['indicators.*.grade_fields.*.id'] = 'nullable|integer|exists:indicator_grade_field,id';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $names = array_map(
            fn ($indicator) => mb_strtolower(trim($indicator['name'])),
            $request->input('indicators')
        );

        if (count($names) !== count(array_unique($names))) {
            throw new Exception('No se pueden repetir los nombres de los indicadores.');
        }

        foreach ($request->input('indicators', []) as $indicator) {
            $fields = $indicator['grade_fields'] ?? [];
            if (!is_array($fields) || empty($fields)) {
                continue;
            }
            $labels = array_map(
                fn ($field) => mb_strtolower(trim((string) ($field['label'] ?? ''))),
                $fields
            );
            if (in_array('', $labels, true)) {
                throw new Exception('El nombre de cada campo de nota es obligatorio.');
            }
            if (count($labels) !== count(array_unique($labels))) {
                throw new Exception('No se pueden repetir los nombres de campos de notas dentro de un mismo indicador.');
            }
        }
    }
}
