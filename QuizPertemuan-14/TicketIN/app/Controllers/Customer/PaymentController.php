<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Exceptions\BusinessException;
use App\Models\BookingModel;
use App\Services\PaymentService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class PaymentController extends BaseController
{
    /** POST /customer/payments – membuat transaksi pembayaran (FR-037, FR-038). */
    public function store(): RedirectResponse
    {
        $booking = (new BookingModel())->where('booking_code', (string) $this->request->getPost('booking_code'))->first();
        if ($booking === null || (int) $booking['user_id'] !== (int) $this->user['id']) {
            throw PageNotFoundException::forPageNotFound();
        }

        try {
            $payment = (new PaymentService())->createPayment($booking, (string) $this->request->getPost('payment_method'));
        } catch (BusinessException $e) {
            return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))->with('error', $e->getMessage());
        }

        return redirect()->to($payment['checkout_url']);
    }
}
