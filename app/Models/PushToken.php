<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class PushToken extends Model
{
    protected $connection = 'mysql';
    protected $table = 'push_token';

    protected $fillable = ['token', 'user_id'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
