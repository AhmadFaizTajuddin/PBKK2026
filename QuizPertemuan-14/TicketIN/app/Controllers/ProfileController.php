<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class ProfileController extends BaseController
{
    public function index(): string
    {
        return $this->render('profile/index', [
            'title'      => 'Profil Saya',
            'activities' => (new ActivityLogModel())->where('user_id', $this->user['id'])->orderBy('id', 'DESC')->findAll(15),
        ]);
    }

    public function update(): RedirectResponse
    {
        $rules = [
            'name'  => 'required|min_length[3]|max_length[100]',
            'phone' => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        (new UserModel())->update($this->user['id'], [
            'name'  => trim((string) $this->request->getPost('name')),
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
        ]);
        $this->audit('profile.updated', 'Memperbarui profil');

        return redirect()->to(site_url('profile'))->with('success', 'Profil diperbarui.');
    }

    public function password(): RedirectResponse
    {
        $rules = [
            'current_password' => 'required',
            'password'         => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        if (! password_verify((string) $this->request->getPost('current_password'), $this->user['password'])) {
            return redirect()->back()->with('error', 'Password saat ini salah.');
        }

        (new UserModel())->update($this->user['id'], ['password' => (string) $this->request->getPost('password')]);
        $this->audit('profile.password_changed', 'Mengubah password');

        return redirect()->to(site_url('profile'))->with('success', 'Password berhasil diubah.');
    }
}
