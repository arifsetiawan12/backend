<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class KasKeluar extends Model
{
    use HasFactory;

    protected $table = 'kas_2210018';
    protected $primaryKey = 'notrans_2210018';
    public $incrementing = false;
    public $timestamps = true;
    protected $keyType = 'string';

    protected $fillable = [
        'notrans_2210018',
        'tanggal_2210018',
        'jumlahuang_2210018',
        'keterangan_2210018',
        'jenis_2210018',
        'iduser_2210018',
    ];

    protected $casts = [
        'tanggal_2210018' => 'date',
        'jumlahuang_2210018' => 'decimal:2',
    ];

    /**
     * Boot method untuk auto-filter hanya kas keluar
     */
    protected static function boot()
    {
        parent::boot();

        // Auto filter untuk jenis = 'keluar' pada setiap query
        static::addGlobalScope('jenis', function (Builder $builder) {
            $builder->where('jenis_2210018', 'keluar');
        });

        // Auto set jenis ke 'keluar' saat create
        static::creating(function ($model) {
            $model->jenis_2210018 = 'keluar';
        });
    }

    /**
     * Relationship dengan User
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'iduser_2210018', 'id');
    }
}
