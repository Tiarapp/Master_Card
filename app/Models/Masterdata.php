<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Masterdata extends Model
{
    use HasFactory;
    protected $table = 'masterdatas';
    protected $fillable = ['name', 'city', 'type'];
}
