<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Part extends Model
{
    public function items() 
    { 
        return $this->hasMany(Item::class)->orderBy('position'); 
    }
}
