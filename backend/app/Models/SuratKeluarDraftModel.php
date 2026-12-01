<?php

namespace App\Models;

use CodeIgniter\Model;

class SuratKeluarDraftModel extends Model
{
    protected $table = 'surat_keluar_drafts';

    protected $primaryKey = 'id';

    protected $useAutoIncrement = true;

    protected $returnType = 'array';

    protected $allowedFields = [
        'created_by',
        'resort_id',
        'no_agenda',
        'no_surat',
        'tanggal',
        'tujuan',
        'perihal',
        'klasifikasi',
        'sifat_surat',
        'isi_surat',
        'penandatangan_id',
        'file_path',
        'finalized_surat_id',
    ];

    protected $useTimestamps = true;

    protected $dateFormat = 'datetime';

    protected $createdField = 'created_at';

    protected $updatedField = 'updated_at';
}
