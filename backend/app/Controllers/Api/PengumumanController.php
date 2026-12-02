<?php
namespace App\Controllers\Api;
use App\Controllers\BaseController;
class PengumumanController extends BaseController
{
    private const DEFAULT_TEXT = 'Selamat datang di e-Office SKSDA SKW II Pemalang. Segera selesaikan tugas dengan deadline hari ini. Rapat koordinasi seksi pukul 13:00 di Ruang Rapat Lt. 2.';
    private const AUDIENCE = ['pegawai', 'kepala-seksi', 'admin'];
    private function reply(array $data, int $code = 200)
    {
        return $this->response->setHeader('Cache-Control', 'no-store')->setStatusCode($code)->setJSON($data);
    }
    private function config(): array
    {
        $row = db_connect()->table('pengumuman')->where('id', 1)->get()->getRowArray();
        if (!$row) return ['text'=>self::DEFAULT_TEXT,'speed'=>30,'enabled'=>true,'audience'=>['pegawai'],'updatedAt'=>null];
        return ['text'=>$row['text'],'speed'=>(int)$row['speed'],'enabled'=>(bool)$row['enabled'],
            'audience'=>json_decode($row['audience'], true, 512, JSON_THROW_ON_ERROR),
            'updatedAt'=>str_replace(' ', 'T', $row['updated_at'])];
    }
    public function index()
    {
        $user = $this->getCurrentUser();
        if (!$user) return $this->reply(['status'=>false], 401);
        $role = ['staf'=>'pegawai','kepala_seksi'=>'kepala-seksi','admin'=>'admin'][$user['role']] ?? null;
        $config = $this->config();
        if (!$config['enabled'] || !in_array($role, $config['audience'], true)) {
            $config = ['text'=>'','speed'=>30,'enabled'=>false,'audience'=>[],'updatedAt'=>null];
        }
        return $this->reply(['status'=>true,'data'=>$config]);
    }
    public function adminConfig()
    {
        if (($this->getCurrentUser()['role'] ?? null) !== 'admin') return $this->reply(['status'=>false], 403);
        return $this->reply(['status'=>true,'data'=>$this->config()]);
    }
    public function update()
    {
        $user = $this->getCurrentUser();
        if (($user['role'] ?? null) !== 'admin') return $this->reply(['status'=>false], 403);
        try { $data = $this->request->getJSON(true); } catch (\Throwable $e) { $data = null; }
        $text = is_string($data['text'] ?? null) ? trim($data['text']) : '';
        $speed = $data['speed'] ?? null;
        $enabled = $data['enabled'] ?? null;
        $audience = $data['audience'] ?? null;
        if (mb_strlen($text)<5 || mb_strlen($text)>500 || !in_array($speed,[15,30,45],true)
            || !is_bool($enabled) || !is_array($audience) || !$audience || !array_is_list($audience)
            || count($audience)>3 || array_filter($audience, static fn($v)=>!is_string($v) || !in_array($v,self::AUDIENCE,true))) {
            return $this->reply(['status'=>false,'message'=>'Konfigurasi pengumuman tidak valid.'],422);
        }
        $now = date('Y-m-d H:i:s');
        $db = db_connect();
        $ok = $db->query('INSERT INTO pengumuman (id,text,speed,enabled,audience,updated_by,created_at,updated_at) VALUES (1,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE text=VALUES(text),speed=VALUES(speed),enabled=VALUES(enabled),audience=VALUES(audience),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)',
            [$text,$speed,(int)$enabled,json_encode(array_values(array_unique($audience)),JSON_THROW_ON_ERROR),(int)$user['id'],$now,$now]);
        if (!$ok) return $this->reply(['status'=>false,'message'=>'Gagal menyimpan pengumuman.'],500);
        return $this->reply(['status'=>true,'data'=>$this->config()]);
    }
}
