<?php

namespace App;

use App\Models\Employee;
use App\Models\EmployeeLevel;
use App\Models\PushToken;
use App\Models\UserConfig;
use App\Notifiable as AppNotifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Traits\CausesActivity;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use AppNotifiable;
    use CausesActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */

    protected $connection = 'opis_db';
    protected $table = 'users';

    protected $fillable = [
        'name', 'email', 'password', 'id_employee', 'role', 'email_verified_at'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'id_ref_apps'       => 'array'
    ];

    protected $appends = ['roles'];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    public function configs()
    {
        return $this->hasMany(UserConfig::class, 'id_user', 'id');
    }

    public function config()
    {
        return $this->hasOne(UserConfig::class, 'id_user', 'id');
    }

    public function pushTokens()
    {
        return $this->hasMany(PushToken::class);
    }

    public static function getUsersEmployeeInfo()
    {
        return Self::with(['employee' => function ($query) {
            return $query->with(['position_now' => function ($position_now) {
                return $position_now->with(['position' => function ($position) {
                    return $position->with('department')->first();
                }])->with('branch')->first();
            }])->first();
        }])->with('config')->where('id', auth()->id())->first();
    }

    public static function getUsers($search = null)
    {
        $user = Self::select('*')
            ->orderBy('id', 'desc');

        // if ($id) {
        //     $user->where('email', '!=', $id);
        // }

        if ($search) {
            $user->where(function ($query) use ($search) {
                $query->where('name', 'LIKE', '%' . $search . '%');
                $query->orWhere('email', 'LIKE', '%' . $search . '%');
            });
        }
        return $user;
    }

    public function receivesBroadcastNotificationsOn()
    {
        return 'App.User.' . $this->id;
    }

    public function getRolesAttribute()
    {
        switch ($this->role) {
            case 0:
                return 'user';
            case 1:
                return 'admin';
            case 2:
                return 'super';
        }
    }


    // Rest omitted for brevity

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }
}
