<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HasilCorrPalet extends Model
{
    use HasFactory;

    protected $table = 'hasil_corr_palet';

    protected $fillable = [
        'corr_detail_id',
        'nomor_palet',
        'tonase',
        'tinggi',
        'pcs_20cm',
        'lembar',
        'status',
        'keterangan',
        'created_by',
        'updated_by',
    ];

    public function corrDetail()
    {
        return $this->belongsTo(CorrDetail::class, 'corr_detail_id');
    }
}
