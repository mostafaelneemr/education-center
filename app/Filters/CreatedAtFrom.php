<?php

namespace App\Filters;


class CreatedAtFrom extends Filter
{

    public function applyFilter($builder)
    {
        return $builder->whereDate($builder->from.'.created_at','>=', request($this->filterName()));
    }
}
