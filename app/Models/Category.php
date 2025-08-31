<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'main_category',
        'sub_category',
        'service',
        'keywords',
        'embedding',
    ];

    protected $casts = [
        'embedding' => 'array'
    ];

    public function getSearchableTextAttribute(){
        return trim($this->main_category . ' ' . $this->sub_category . ' ' . $this->service . ' ' . $this->keywords);
    }

}
