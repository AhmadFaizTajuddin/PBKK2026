<?php

namespace App\Controllers\Admin;

use App\Services\BookingService;
use App\Services\ReportService;

class DashboardController extends AdminBaseController
{
    public function index(): string
    {
        (new BookingService())->expireOverdue();

        return $this->render('admin/dashboard', [
            'title' => 'Dashboard',
            'stats' => (new ReportService())->dashboard($this->eventIds()),
        ]);
    }
}
