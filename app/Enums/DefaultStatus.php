<?php

namespace App\Enums;


enum DefaultStatus: string
{
    case Active = "1" ;
    case Inactive = "0" ;

    public static function values(): array
    {
        return array_column(self::cases(), 'value','name');
    }

    public static function values_lang($replaceInActiveValue = false): array
    {
        $data = [];
        foreach (self::cases() as  $row){
            if($replaceInActiveValue && $row->value == "0"){
                $data['-1'] =  __($row->name);
                continue;
            }
            $data[$row->value] =  __($row->name) ;
        }
        return $data;
    }

}
