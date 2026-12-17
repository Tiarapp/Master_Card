<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $connection = 'fbteknik';
    protected $table = 'TOPTK';
    protected $primaryKey = 'NoOP';
    public $incrementing = false;
    protected $fillable = [
        'NoOP',
        'TglPesan',
        'NamaSupp',
        'TotalRp',
        'Aktif',
        'Periode'
    ];
}
