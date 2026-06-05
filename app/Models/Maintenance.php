<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Maintenance extends Model
{
    //
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $connection = 'opis_db';
    protected $table = 'm_maintenance';

    protected $fillable = [
        "msg",
        "status",
        "type",
        "id_ref_apps"
    ];

    public static function getMsgMaintenance()
    {
        $maintenance = Self::select('*')
            ->orderBy('id', 'desc');
        return $maintenance;
    }

    public static function getMsgMaintenanceShow()
    {
        $maintenance = Self::select('*')
            ->orderBy('id', 'desc')
            ->where('status', 'show')->where(function ($query) {
                return $query->whereJsonLength('id_ref_apps', 0)->orWhereJsonContains('id_ref_apps', 2);
            })->get();
        return $maintenance;
    }

    public static function getMsgMaintenanceFirstShow()
    {
        $maintenance = Self::select('*')
            ->orderBy('id', 'desc')
            ->where('status', 'show')->first();
        return $maintenance;
    }
}
