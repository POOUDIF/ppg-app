<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DSubAgendaComment extends Model
{
    protected $guarded = [];

    public function subAgenda()
    {
        return $this->belongsTo(DEmpSubAgenda::class, 'id_sub_agenda', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    public static function getComments($id_sub_agenda)
    {
        $comments = Self::where('id_sub_agenda', $id_sub_agenda)->with(['employee' => function ($query) {
            $query->with(['position_now' => function ($position_now) {
                $position_now->with(['position' => function ($position) {
                    $position->with('department');
                }])->with('branch');
            }]);
        }]);

        return $comments->get();
    }
}
