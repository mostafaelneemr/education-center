<?php

namespace App\Filters;


class Mobile extends Filter
{
    public function applyFilter($builder)
    {
        return $builder->where($this->filterName(),'LIKE','%'. request($this->filterName()).'%');
    }
}
