<?php

namespace App\Observers;

use App\Models\DLeave;
use Carbon\Carbon;

class DLeaveObserver
{

    public function created(DLeave $dLeave)

    {
        // "generate code"
        $dLeave->code = 'HR-LV/' . \Str::upper(\Str::random(6)) . '/' . Carbon::now()->format('dmy');
        $dLeave->save();
    }
}
