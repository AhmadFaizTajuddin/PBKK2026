<?php

namespace App\Controllers\Admin;

use App\Models\ActivityLogModel;
use App\Models\PaymentLogModel;

class SettingsController extends AdminBaseController
{
    public function index(): string
    {
        $config = config('Tiketin');

        return $this->render('admin/settings/index', [
            'title'    => 'Pengaturan',
            'config'   => $config,
            'env'      => ENVIRONMENT,
            'php'      => PHP_VERSION,
            'ci'       => \CodeIgniter\CodeIgniter::CI_VERSION,
            'db'       => db_connect()->getPlatform() . ' ' . db_connect()->getVersion(),
            'webhook'  => site_url('webhooks/payment'),
        ]);
    }

    public function logs(): string
    {
        $logs = (new ActivityLogModel())->select('activity_logs.*, users.name, users.email')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->orderBy('activity_logs.id', 'DESC')->findAll(2000);

        return $this->render('admin/settings/logs', ['title' => 'Log Aktivitas', 'logs' => $logs]);
    }

    public function paymentLogs(): string
    {
        $logs = (new PaymentLogModel())->select('payment_logs.*, payments.payment_reference')
            ->join('payments', 'payments.id = payment_logs.payment_id', 'left')
            ->orderBy('payment_logs.id', 'DESC')->findAll(1000);

        return $this->render('admin/settings/payment_logs', ['title' => 'Log Callback Pembayaran', 'logs' => $logs]);
    }
}
