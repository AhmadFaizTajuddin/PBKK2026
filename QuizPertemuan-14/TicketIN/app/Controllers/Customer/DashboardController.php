<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Services\TicketService;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $uid = (int) $this->user['id'];

        $upcoming = (new TicketService())->query()
            ->where('bookings.user_id', $uid)->where('e_tickets.status', 'valid')
            ->where('events.event_date >=', date('Y-m-d'))
            ->orderBy('events.event_date')->limit(5)->get()->getResultArray();

        $bookings = new BookingModel();

        return $this->render('customer/dashboard', [
            'title'    => 'Dashboard',
            'upcoming' => $upcoming,
            'pending'  => (new BookingModel())->withEvent()->where('bookings.user_id', $uid)->where('bookings.status', 'pending')->where('bookings.expired_at >', date('Y-m-d H:i:s'))->orderBy('bookings.id', 'DESC')->findAll(),
            'stats'    => [
                'bookings' => $bookings->where('user_id', $uid)->countAllResults(),
                'paid'     => (new BookingModel())->where('user_id', $uid)->where('status', 'paid')->countAllResults(),
                'tickets'  => (new TicketService())->query()->where('bookings.user_id', $uid)->where('e_tickets.status !=', 'cancelled')->countAllResults(),
                'spent'    => (float) ((new BookingModel())->selectSum('total_amount')->where('user_id', $uid)->where('status', 'paid')->first()['total_amount'] ?? 0),
            ],
        ]);
    }
}
