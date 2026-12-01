<?php

namespace App\Models;

use CodeIgniter\Model;

class SuratKeluarModel extends Model
{
    protected $table            = 'surat_keluar';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'created_by',
        'resort_id',
        'no_agenda',
        'no_surat',
        'tanggal',
        'tujuan',
        'perihal',
        'klasifikasi',
        'file_path',
        'isi_surat',
        'sifat_surat',
        'penandatangan_id',
        'penandatangan_nama',
        'penandatangan_jabatan',
    ];

    protected $useTimestamps = true;

    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
}