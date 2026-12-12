<?php

namespace App\Controllers\Admin;

use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Kelola pengguna (FR-005, FR-007) – khusus admin.
 */
class UserController extends AdminBaseController
{
    public function index(): string
    {
        $role  = (string) $this->request->getGet('role');
        $model = (new UserModel())->withRole();
        if (in_array($role, ['admin', 'organizer', 'officer', 'customer'], true)) {
            $model->where('roles.role_name', $role);
        }

        return $this->render('admin/users/index', [
            'title' => 'Data Pengguna',
            'users' => $model->orderBy('users.id', 'DESC')->findAll(),
            'role'  => $role,
        ]);
    }

    public function new(): string
    {
        return $this->form(['status' => 'active']);
    }

    public function create(): RedirectResponse
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data          = $this->only(['name', 'email', 'phone', 'role_id', 'status', 'password']);
        $data['email'] = strtolower($data['email']);
        $data['phone'] = $data['phone'] ?: null;
        $id            = (new UserModel())->insert($data);
        $this->audit('user.created', "Pengguna #{$id} {$data['email']} dibuat");

        return redirect()->to(site_url('admin/users'))->with('success', 'Pengguna ditambahkan.');
    }

    public function edit(int $id): string
    {
        return $this->form($this->findUser($id));
    }

    public function update(int $id): RedirectResponse
    {
        $user = $this->findUser($id);
        if (! $this->validate($this->rules($id))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data          = $this->only(['name', 'email', 'phone', 'role_id', 'status', 'password']);
        $data['email'] = strtolower($data['email']);
        $data['phone'] = $data['phone'] ?: null;
        if ($data['password'] === '') {
            unset($data['password']);
        }
        if ($id === (int) $this->user['id']) {
            // Admin tidak dapat menurunkan role atau menonaktifkan akunnya sendiri.
            unset($data['role_id'], $data['status']);
        }
        (new UserModel())->update($id, $data);
        $this->audit('user.updated', "Pengguna #{$id} {$user['email']} diperbarui");

        return redirect()->to(site_url('admin/users'))->with('success', 'Pengguna diperbarui.');
    }

    public function toggle(int $id): RedirectResponse
    {
        $user = $this->findUser($id);
        if ($id === (int) $this->user['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        $status = $user['status'] === 'active' ? 'inactive' : 'active';
        (new UserModel())->update($id, ['status' => $status]);
        $this->audit('user.status', "Pengguna #{$id} {$user['email']} menjadi {$status}");

        return redirect()->back()->with('success', 'Status pengguna diubah menjadi ' . $status . '.');
    }

    public function delete(int $id): RedirectResponse
    {
        $user = $this->findUser($id);
        if ($id === (int) $this->user['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }
        (new UserModel())->delete($id); // soft delete: histori transaksi tetap terjaga
        $this->audit('user.deleted', "Pengguna #{$id} {$user['email']} dihapus");

        return redirect()->to(site_url('admin/users'))->with('success', 'Pengguna dihapus.');
    }

    private function findUser(int $id): array
    {
        $user = (new UserModel())->findWithRole($id);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $user;
    }

    private function form(array $user): string
    {
        return $this->render('admin/users/form', [
            'title'   => isset($user['id']) ? 'Edit Pengguna' : 'Tambah Pengguna',
            'account' => $user,
            'roles'   => (new RoleModel())->findAll(),
        ]);
    }

    private function rules(?int $id = null): array
    {
        return [
            'name'     => 'required|min_length[3]|max_length[100]',
            'email'    => 'required|valid_email|max_length[150]|is_unique[users.email,id,' . ($id ?? 0) . ']',
            'phone'    => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'role_id'  => 'required|is_not_unique[roles.id]',
            'status'   => 'required|in_list[active,inactive]',
            'password' => ($id ? 'permit_empty' : 'required') . '|min_length[8]|max_length[72]',
        ];
    }
}
