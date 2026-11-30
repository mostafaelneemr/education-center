<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable
{
    use SoftDeletes, Notifiable,LogsActivity;

    public $incrementing = false;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $maxId = (int) static::withTrashed()->max($model->getKeyName());
                $model->{$model->getKeyName()} = $maxId + 1;
            }
        });
    }

    protected $table = 'users';
    public $timestamps = true;
    public $primaryKey = 'id';
    public $modelPath = 'App\Models\User';
    protected $dates = ['created_at', 'updated_at', 'deleted_at'];
    protected $fillable = [
        'id',
        'name',
        'email',
        'mobile',
        'password',
        'status',
        'permission_group_id',
        'default_language',
        'two_fa_secret',
        'department_id',
        'force_reset_password',
    ];

    //Log Activity
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $hidden = array('password', 'remember_token');


    public static function UserPerms($userID)
    {
        return User::find($userID)->permissionList->pluck('route_name');
    }

    public function permission_group()
    {
        return $this->belongsTo('App\Models\PermissionGroup', 'permission_group_id','id');
    }

    public function permissionList()
    {
        return $this->hasManyThrough('App\Models\Permission', 'App\Models\PermissionGroup', 'id', 'permission_group_id', 'permission_group_id');
    }

    /**
     * المراسلات التي أرسلها هذا الموظف لأولياء الأمور
     */
    public function sentCommunications()
    {
        return $this->hasMany(ParentCommunication::class, 'sender_user_id', 'id');
    }
}
