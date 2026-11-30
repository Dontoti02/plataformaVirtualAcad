<?php

namespace Modules\Tenant\Modules\Home\Repositories;

use Illuminate\Http\Request;
use Modules\Tenant\Modules\Classroom\Repositories\QualityMonitoringRepository;
use Modules\Tenant\Modules\User\Helpers\RolHelper;

class HomeQualityRepository
{
    public static function home()
    {
        RolHelper::validateQualityMonitorAccess();

        $monitoring = QualityMonitoringRepository::list(new Request());

        $summaryStats = $monitoring['summary'];

        return [
            'date' => $monitoring['date'],
            'day_name' => $monitoring['day_name'],
            'period' => $monitoring['period'],
            'summary' => [
                [
                    'title' => 'Programas vigentes',
                    'value' => $summaryStats['active_programs'],
                ],
                [
                    'title' => 'Clases activas',
                    'value' => $summaryStats['total_classrooms'],
                ],
                [
                    'title' => 'Programadas hoy',
                    'value' => $summaryStats['scheduled_on_date'],
                ],
                [
                    'title' => 'Asistencias hoy',
                    'value' => $summaryStats['attendance_on_date'],
                ],
            ],
            'stats' => $summaryStats,
            'study_programs' => $monitoring['study_programs'],
        ];
    }
}
