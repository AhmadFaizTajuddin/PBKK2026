<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    public function login(): string
    {
        return $this->authView('auth/login', ['title' => 'Masuk']);
    }

    /** FR-002: login dengan email dan password. */
    public function processLogin(): RedirectResponse
    {
        if (! $this->validate(['email' => 'required|valid_email', 'password' => 'required'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Pembatasan percobaan login sederhana per IP + email.
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $throttle = service('throttler');
        if (! $throttle->check('login-' . md5($this->request->getIPAddress() . $email), 5, MINUTE)) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan login. Coba lagi dalam 1 menit.');
        }

        $users = new UserModel();
        $user  = $users->findByEmail($email);
        if ($user === null || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            $this->audit('auth.login_failed', 'Login gagal untuk ' . $email);

            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda dinonaktifkan. Hubungi admin.');
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $users->update($user['id'], ['password' => (string) $this->request->getPost('password')]);
        }

        session()->regenerate(true);
        session()->set(['user_id' => (int) $user['id'], 'role' => $user['role_name']]);
        $users->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        (new \App\Models\ActivityLogModel())->log('auth.login', 'Login berhasil', (int) $user['id']);

        $target = session('redirect_after_login');
        session()->remove('redirect_after_login');
        if (is_string($target) && str_starts_with($target, base_url())) {
            return redirect()->to($target);
        }

        return redirect()->to(home_url_for(current_user(true)));
    }

    public function register(): string
    {
        return $this->authView('auth/register', ['title' => 'Daftar Akun']);
    }

    /** FR-001: registrasi customer. */
    public function processRegister(): RedirectResponse
    {
        $rules = [
            'name'             => 'required|min_length[3]|max_length[100]',
            'email'            => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone'            => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'password'         => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];
        $messages = [
            'email'            => ['is_unique' => 'Email sudah terdaftar.'],
            'password_confirm' => ['matches' => 'Konfirmasi password tidak sama.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $role = (new RoleModel())->where('role_name', 'customer')->first();
        $id   = (new UserModel())->insert([
            'role_id'  => $role['id'],
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => trim((string) $this->request->getPost('phone')) ?: null,
            'password' => (string) $this->request->getPost('password'),
            'status'   => 'active',
        ]);
        (new \App\Models\ActivityLogModel())->log('auth.register', 'Registrasi customer', (int) $id);

        return redirect()->to(site_url('login'))->with('success', 'Akun berhasil dibuat. Silakan login.');
    }

    /** FR-003 */
    public function logout(): RedirectResponse
    {
        if (session('user_id')) {
            $this->audit('auth.logout', 'Logout');
        }
        session()->destroy();

        return redirect()->to(site_url('login'))->with('success', 'Anda telah logout.');
    }

    public function forgot(): string
    {
        return $this->authView('auth/forgot', ['title' => 'Lupa Password']);
    }

    /** FR-004: kirim tautan reset password. */
    public function processForgot(): RedirectResponse
    {
        if (! $this->validate(['email' => 'required|valid_email'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $users = new UserModel();
        $user  = $users->findByEmail((string) $this->request->getPost('email'));
        if ($user !== null && $user['status'] === 'active') {
            $token = bin2hex(random_bytes(32));
            $users->update($user['id'], [
                'reset_token_hash' => hash('sha256', $token),
                'reset_expires_at' => date('Y-m-d H:i:s', time() + 3600),
            ]);
            $link = site_url('reset-password/' . $token);

            $email = service('email');
            $email->setFrom(config('Email')->fromEmail ?: 'no-reply@tiketin.local', 'TIKETIN');
            $email->setTo($user['email']);
            $email->setSubject('Reset Password TIKETIN');
            $email->setMailType('html');
            $email->setMessage(view('emails/reset_password', ['user' => $user, 'link' => $link]));
            if (! @$email->send(false) && ENVIRONMENT !== 'production') {
                // Tanpa SMTP di development: tautan dicatat di log.
                log_message('notice', 'Reset password link for {email}: {link}', ['email' => $user['email'], 'link' => $link]);
            }
            (new \App\Models\ActivityLogModel())->log('auth.forgot_password', 'Permintaan reset password', (int) $user['id']);
        }

        // Pesan sama untuk email terdaftar maupun tidak (mencegah enumerasi akun).
        return redirect()->to(site_url('login'))->with('success', 'Jika email terdaftar, tautan reset password telah dikirim.');
    }

    public function reset(string $token): string|RedirectResponse
    {
        if ($this->findByResetToken($token) === null) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Tautan reset tidak valid atau kedaluwarsa.');
        }

        return $this->authView('auth/reset', ['title' => 'Reset Password', 'token' => $token]);
    }

    public function processReset(): RedirectResponse
    {
        $token = (string) $this->request->getPost('token');
        $user  = $this->findByResetToken($token);
        if ($user === null) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Tautan reset tidak valid atau kedaluwarsa.');
        }
        if (! $this->validate(['password' => 'required|min_length[8]|max_length[72]', 'password_confirm' => 'required|matches[password]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        (new UserModel())->update($user['id'], [
            'password'         => (string) $this->request->getPost('password'),
            'reset_token_hash' => null,
            'reset_expires_at' => null,
        ]);
        (new \App\Models\ActivityLogModel())->log('auth.reset_password', 'Password direset', (int) $user['id']);

        return redirect()->to(site_url('login'))->with('success', 'Password berhasil diubah. Silakan login.');
    }

    private function authView(string $view, array $data): string
    {
        $data['side'] = (new \App\Models\BannerModel())->active()[0] ?? null;

        return $this->render($view, $data);
    }

    private function findByResetToken(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return (new UserModel())
            ->where('reset_token_hash', hash('sha256', $token))
            ->where('reset_expires_at >', date('Y-m-d H:i:s'))
            ->first();
    }
}
