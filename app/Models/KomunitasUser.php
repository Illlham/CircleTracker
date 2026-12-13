<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class KomunitasUser extends Pivot
{
    protected $table = 'komunitas_user';
    protected $primaryKey = 'id';
    public $incrementing = true;

    protected $fillable = [
        'komunitas_id',
        'user_id',
        'role',
        'status_tawaran_admin',
        'status_anggota',
    ];

    public function komunitas()
    {
        return $this->belongsTo(Komunitas::class, 'komunitas_id', 'komunitas_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
