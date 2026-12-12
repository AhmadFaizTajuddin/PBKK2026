<?php

namespace App\Controllers\Admin;

use App\Models\PaymentModel;
use App\Services\PaymentService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class PaymentController extends AdminBaseController
{
    public function index(): string
    {
        $status = (string) $this->request->getGet('status');
        $model  = (new PaymentModel())
            ->select('payments.*, bookings.booking_code, bookings.customer_name, bookings.status AS booking_status, events.event_name, u.name AS verifier')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users u', 'u.id = payments.verified_by', 'left');
        if (($ids = $this->eventIds()) !== null) {
            $model->whereIn('bookings.event_id', $ids);
        }
        if (in_array($status, ['pending', 'paid', 'failed', 'expired', 'refunded'], true)) {
            $model->where('payments.payment_status', $status);
        }

        return $this->render('admin/payments/index', [
            'title'    => 'Data Pembayaran',
            'payments' => $model->orderBy('payments.id', 'DESC')->findAll(2000),
            'status'   => $status,
            'methods'  => config('Tiketin')->paymentMethods,
        ]);
    }

    /** Verifikasi manual (konfirmasi transfer) oleh admin/organizer. */
    public function verify(int $id): RedirectResponse
    {
        $payment = (new PaymentModel())->select('payments.*, bookings.event_id')->join('bookings', 'bookings.id = payments.booking_id')->where('payments.id', $id)->first();
        $ids     = $this->eventIds();
        if ($payment === null || ($ids !== null && ! in_array((int) $payment['event_id'], $ids, true))) {
            throw PageNotFoundException::forPageNotFound();
        }

        $result = (new PaymentService())->markPaid($id, (int) $this->user['id']);

        return redirect()->back()->with(...match ($result) {
            'paid'         => ['success', 'Pembayaran diverifikasi dan e-ticket diterbitkan.'],
            'already_paid' => ['error', 'Pembayaran sudah berstatus paid/refunded.'],
            default        => ['error', 'Pembayaran dicatat, tetapi booking tidak aktif lagi dan stok tidak tersedia. Lakukan refund.'],
        });
    }
}
