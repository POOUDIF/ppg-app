<?php

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

function findWh(Collection $refWorkingHours, CarbonImmutable $day, Int $idBranch = null, $idDepartment = null, $idPosition = null)
{
    $days = array_keys(Carbon::getDays());
    $whToday = $refWorkingHours->filter(function ($wh) use ($days, $day) {
        return in_array($day->dayOfWeek, array_intersect($days, $wh->working_days), true);
    });
    $filteredWh = null;
    // check employee working hour position
    if (isset($idPosition)) {
        $filteredWh = $whToday->first(function ($wh) use ($idPosition) {
            // check employee department on working hour
            if (in_array($idPosition, $wh->selected_for) && $wh->id_wh_opt == 4) return $wh;
        });
        if ($filteredWh) return $filteredWh;
    }

    // check employee working hour department
    if (isset($idDepartment)) {
        $filteredWh = $whToday->first(function ($wh) use ($idDepartment) {
            // check employee department on working hour
            if (in_array($idDepartment, $wh->selected_for) && $wh->id_wh_opt == 3) return $wh;
        });
        if ($filteredWh) return $filteredWh;
    }


    $filteredWh = $whToday->first(function ($wh) use ($idBranch) {
        // check employee branch on working hour
        if ($idBranch) {
            if (in_array($idBranch, $wh->selected_for) && $wh->id_wh_opt == 2)
                return $wh;
        }
        // check employee all working hour
        if ($wh->id_wh_opt == 1) return $wh;
    });

    return $filteredWh;
}
