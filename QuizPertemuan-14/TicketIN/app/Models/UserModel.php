<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table          = 'users';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'role_id', 'name', 'email', 'password', 'phone', 'status',
        'reset_token_hash', 'reset_expires_at', 'last_login_at',
    ];

    protected $beforeInsert = ['hashPassword'];
    protected $beforeUpdate = ['hashPassword'];

    /**
     * Hash password otomatis bila field 'password' berisi plaintext (NFR-002).
     */
    protected function hashPassword(array $data): array
    {
        if (isset($data['data']['password']) && $data['data']['password'] !== '') {
            $info = password_get_info($data['data']['password']);
            if ($info['algo'] === null || $info['algo'] === 0) {
                $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
            }
        } elseif (array_key_exists('password', $data['data'] ?? [])) {
            unset($data['data']['password']);
        }

        return $data;
    }

    public function withRole(): self
    {
        $this->select('users.*, roles.role_name')->join('roles', 'roles.id = users.role_id');

        return $this;
    }

    public function findByEmail(string $email): ?array
    {
        return $this->withRole()->where('users.email', strtolower(trim($email)))->first();
    }

    public function findWithRole(int $id): ?array
    {
        return $this->withRole()->where('users.id', $id)->first();
    }

    /** @return list<array> */
    public function byRole(string $role): array
    {
        return $this->withRole()->where('roles.role_name', $role)->where('users.status', 'active')->orderBy('users.name')->findAll();
    }
}
