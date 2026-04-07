<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Intransit extends Model
{
    protected $table = 'intransit';

    protected $fillable = [
        'kdcab',
        'kdtk',
        'nama_toko',
        'nonota',
        'jenis_masalah',
        'tgl_kirim',
        'qty_sj',
        'nilai_sj',
        'no_btb',
        'qty_bpb',
        'nilai_btb',
        'qty_selisih',
        'nilai_selisih',
        'nama_item',
        'keterangan',
    ];

    protected $casts = [
        'tgl_kirim' => 'date',
    ];
}