<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table         = 'activity_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = ['user_id', 'activity', 'description', 'ip_address', 'user_agent'];

    /**
     * Catat aktivitas penting (NFR-015).
     */
    public function log(string $activity, ?string $description = null, ?int $userId = null): void
    {
        $request = service('request');
        $userId ??= session('user_id') ?: null;

        $ip = null;
        $agent = null;
        if (! is_cli() && method_exists($request, 'getIPAddress')) {
            $ip    = $request->getIPAddress();
            $agent = mb_substr((string) $request->getUserAgent(), 0, 255);
        }

        $this->insert([
            'user_id'     => $userId,
            'activity'    => $activity,
            'description' => $description !== null ? mb_substr($description, 0, 500) : null,
            'ip_address'  => $ip,
            'user_agent'  => $agent,
        ]);
    }
}
