<?php

namespace App\Repositories\User;

use App\Models\User;
use App\Repositories\BaseRepository;
use Illuminate\Support\Facades\DB;

class UserRepository extends BaseRepository
{

    protected $modeler = User::class;

    /**
     * @param $data
     * @return array
     */
    public function getDataTableQuery()
    {

        return $this->modeler
         ->select([
             'users.id',
             'permission_groups.name as permission_group_name',
             'users.permission_group_id',
             'users.status',
             "users.name",
             'users.email',
             'users.mobile',
             'users.created_at'])
            ->leftjoin('permission_groups','permission_groups.id','users.permission_group_id');
    }
    public function get(array $columns = [ '*' ])
    {
        return $this->modeler
            ->select([
                'users.id as id',
                DB::raw("name"),
           ])->get();
    }
}
