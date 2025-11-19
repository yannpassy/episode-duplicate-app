<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Block extends Model
{
    public function blockFields() 
    { 
        return $this->hasMany(BlockField::class); 
    }

    public function medias() 
    { 
        return $this->hasMany(Media::class); 
    }
}
