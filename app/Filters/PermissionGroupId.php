<?php

namespace App\Filters;

class PermissionGroupId extends Filter
{
    public function applyFilter($builder)
    {
        return $builder->where($this->filterName(), request($this->filterName()));
    }
}
