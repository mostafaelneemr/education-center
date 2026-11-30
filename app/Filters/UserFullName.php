<?php

namespace App\Filters;

class UserFullName extends Filter
{
    public function applyFilter($builder)
    {
        // جدول المستخدمين يحتوي على عمود name فقط (لا يوجد firstname / lastname)
        return $builder->where('users.name', 'LIKE', '%' . request($this->filterName()) . '%');
    }
}
