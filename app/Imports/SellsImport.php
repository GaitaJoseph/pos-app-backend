<?php

namespace App\Imports;

use App\Models\Sell;
use Maatwebsite\Excel\Concerns\ToModel;


class SellsImport implements ToModel
{
   
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {

        return new Sell([
         
        ]);
    }
}
