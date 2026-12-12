<?php

namespace App\Controllers\Admin;

use App\Exceptions\BusinessException;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\BookingService;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class BookingController extends AdminBaseController
{
    public function index(): string
    {
        (new BookingService())->expireOverdue();
        $f     = ['status' => (string) $this->request->getGet('status'), 'event_id' => (int) $this->request->getGet('event_id')];
        $model = (new BookingModel())->withEvent();
        if (($ids = $this->eventIds()) !== null) {
            $model->whereIn('bookings.event_id', $ids);
        }
        if (in_array($f['status'], ['pending', 'paid', 'expired', 'cancelled', 'refunded'], true)) {
            $model->where('bookings.status', $f['status']);
        }
        if ($f['event_id']) {
            $model->where('bookings.event_id', $f['event_id']);
        }

        return $this->render('admin/bookings/index', [
            'title'    => 'Data Pemesanan',
            'bookings' => $model->orderBy('bookings.id', 'DESC')->findAll(2000),
            'events'   => $this->eventOptions(),
            'filters'  => $f,
        ]);
    }

    public function show(string $code): string
    {
        $booking = $this->findBooking($code);

        return $this->render('admin/bookings/show', [
            'title'    => 'Booking ' . $code,
            'booking'  => $booking,
            'items'    => (new BookingItemModel())->where('booking_id', $booking['id'])->findAll(),
            'payments' => (new PaymentModel())->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll(),
            'tickets'  => (new TicketService())->forBooking((int) $booking['id']),
        ]);
    }

    public function refund(string $code): RedirectResponse
    {
        $booking = $this->findBooking($code);
        if (! $this->validate(['reason' => 'required|max_length[200]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        try {
            (new BookingService())->refund((int) $booking['id'], (int) $this->user['id'], (string) $this->request->getPost('reason'));
        } catch (BusinessException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Booking ditandai refunded, tiket dibatalkan dan stok dikembalikan.');
    }

    public function cancel(string $code): RedirectResponse
    {
        $booking = $this->findBooking($code);
        if (! (new BookingService())->release((int) $booking['id'], 'cancelled')) {
            return redirect()->back()->with('error', 'Hanya booking pending yang dapat dibatalkan.');
        }
        $this->audit('booking.cancelled_admin', "Booking {$code} dibatalkan oleh pengelola");

        return redirect()->back()->with('success', 'Booking dibatalkan dan stok dilepas.');
    }

    private function findBooking(string $code): array
    {
        $booking = (new BookingModel())->findByCode($code);
        $ids     = $this->eventIds();
        if ($booking === null || ($ids !== null && ! in_array((int) $booking['event_id'], $ids, true))) {
            throw PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        return $booking;
    }
}
