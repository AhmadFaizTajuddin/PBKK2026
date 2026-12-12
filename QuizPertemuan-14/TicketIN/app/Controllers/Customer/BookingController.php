<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Exceptions\BusinessException;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class BookingController extends BaseController
{
    /**
     * Halaman checkout: ringkasan, data pemesan & peserta (FR-027 s.d. FR-030).
     */
    public function checkout(string $slug): string|RedirectResponse
    {
        $event = (new EventModel())->findPublishedBySlug($slug);
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        $qty   = array_filter(array_map('intval', (array) $this->request->getGet('qty')), static fn ($q) => $q > 0);
        $back  = redirect()->to(site_url('events/' . $slug));
        if ($qty === []) {
            return $back->with('error', 'Pilih minimal satu tiket.');
        }

        $categories = (new TicketCategoryModel())->where('event_id', $event['id'])->whereIn('id', array_keys($qty))->findAll();
        $lines      = [];
        foreach ($categories as $c) {
            $q = $qty[$c['id']];
            if (! BookingService::isOnSale($c)) {
                return $back->with('error', "Tiket {$c['ticket_name']} sedang tidak dijual.");
            }
            if ($q > (int) $c['max_per_order']) {
                return $back->with('error', "Maksimal {$c['max_per_order']} tiket {$c['ticket_name']} per transaksi.");
            }
            if ($q > BookingService::available($c)) {
                return $back->with('error', "Sisa tiket {$c['ticket_name']} tidak mencukupi.");
            }
            $lines[] = ['category' => $c, 'price' => $c['price'], 'quantity' => $q];
        }
        if ($lines === []) {
            return $back->with('error', 'Kategori tiket tidak valid.');
        }

        return $this->render('customer/checkout', [
            'title'  => 'Checkout',
            'event'  => $event,
            'lines'  => $lines,
            'totals' => BookingService::calculateTotals($lines, (float) config('Tiketin')->adminFee),
            'timeout' => config('Tiketin')->paymentTimeoutMinutes,
        ]);
    }

    /** POST /customer/bookings – membuat booking & reservasi stok (FR-031 s.d. FR-033). */
    public function store(): RedirectResponse
    {
        $rules = [
            'event_id'       => 'required|is_natural_no_zero',
            'customer_name'  => 'required|min_length[3]|max_length[100]',
            'customer_email' => 'required|valid_email|max_length[150]',
            'customer_phone' => 'required|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'qty'            => 'required',
            'agree'          => 'required',
        ];
        if (! $this->validate($rules, ['agree' => ['required' => 'Anda harus menyetujui syarat & ketentuan.']])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $booking = (new BookingService())->create(
                (int) $this->user['id'],
                (int) $this->request->getPost('event_id'),
                (array) $this->request->getPost('qty'),
                [
                    'name'  => (string) $this->request->getPost('customer_name'),
                    'email' => (string) $this->request->getPost('customer_email'),
                    'phone' => (string) $this->request->getPost('customer_phone'),
                ],
                (array) $this->request->getPost('attendees'),
            );
        } catch (BusinessException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))
            ->with('success', 'Booking berhasil dibuat. Selesaikan pembayaran sebelum batas waktu.');
    }

    /** Riwayat pemesanan (FR-035). */
    public function index(): string
    {
        (new BookingService())->expireOverdue();
        $status = (string) $this->request->getGet('status');
        $model  = (new BookingModel())->withEvent()->where('bookings.user_id', $this->user['id']);
        if (in_array($status, ['pending', 'paid', 'expired', 'cancelled', 'refunded'], true)) {
            $model->where('bookings.status', $status);
        }

        return $this->render('customer/bookings', [
            'title'    => 'Riwayat Pemesanan',
            'bookings' => $model->orderBy('bookings.id', 'DESC')->paginate(10),
            'pager'    => $model->pager,
            'status'   => $status,
        ]);
    }

    /** Detail booking + ringkasan tagihan + pilihan pembayaran (FR-036). */
    public function show(string $code): string
    {
        $booking = $this->ownBooking($code);
        if ($booking['status'] === 'pending' && strtotime($booking['expired_at']) <= time()) {
            (new BookingService())->release((int) $booking['id'], 'expired');
            $booking = $this->ownBooking($code);
        }

        return $this->render('customer/booking_detail', [
            'title'    => 'Booking ' . $booking['booking_code'],
            'booking'  => $booking,
            'items'    => (new BookingItemModel())->where('booking_id', $booking['id'])->findAll(),
            'payments' => (new PaymentModel())->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll(),
            'tickets'  => $booking['status'] === 'paid' || $booking['status'] === 'refunded' ? (new TicketService())->forBooking((int) $booking['id']) : [],
            'methods'  => config('Tiketin')->paymentMethods,
        ]);
    }

    public function cancel(string $code): RedirectResponse
    {
        $booking = $this->ownBooking($code);
        if ($booking['status'] !== 'pending' || ! (new BookingService())->release((int) $booking['id'], 'cancelled')) {
            return redirect()->back()->with('error', 'Booking tidak dapat dibatalkan.');
        }

        return redirect()->to(site_url('customer/bookings/' . $code))->with('success', 'Booking dibatalkan dan stok tiket dilepas.');
    }

    /** Bukti transaksi (FR-044). */
    public function receipt(string $code): string
    {
        $booking = $this->ownBooking($code);
        if ($booking['status'] !== 'paid' && $booking['status'] !== 'refunded') {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('customer/receipt', [
            'booking' => $booking,
            'items'   => (new BookingItemModel())->where('booking_id', $booking['id'])->findAll(),
            'payment' => (new PaymentModel())->where('booking_id', $booking['id'])->whereIn('payment_status', ['paid', 'refunded'])->orderBy('id', 'DESC')->first(),
        ]);
    }

    private function ownBooking(string $code): array
    {
        $booking = (new BookingModel())->findByCode($code);
        if ($booking === null || (int) $booking['user_id'] !== (int) $this->user['id']) {
            throw PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        return $booking;
    }
}
