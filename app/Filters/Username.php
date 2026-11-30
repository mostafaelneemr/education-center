<?php

namespace App\Filters;


class Username extends Filter
{
    public function applyFilter($builder)
    {
        return $builder->where($this->filterName(),'LIKE', '%'.request($this->filterName()).'%');
    }
}
