<?php

namespace App\Controllers;

use App\Libraries\Payment\SandboxGateway;
use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\PaymentService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class PaymentController extends BaseController
{
    /**
     * Callback payment gateway (FR-039, FR-040). Tidak memakai sesi login;
     * keaslian diverifikasi dengan signature.
     */
    public function webhook(): ResponseInterface
    {
        $headers = [];
        foreach ($this->request->headers() as $name => $header) {
            $headers[strtolower($name)] = $header->getValueLine();
        }

        $result = (new PaymentService())->handleWebhook(
            (string) $this->request->getBody(),
            $headers,
            $this->request->getIPAddress(),
        );

        return $this->response->setStatusCode($result['code'])->setJSON(['result' => $result['result']]);
    }

    /**
     * Halaman simulasi pembayaran untuk gateway sandbox.
     */
    public function sandbox(string $reference): string
    {
        [$payment, $booking] = $this->sandboxPayment($reference);

        return $this->render('customer/sandbox_payment', [
            'title'   => 'Simulasi Pembayaran',
            'payment' => $payment,
            'booking' => $booking,
            'methods' => config('Tiketin')->paymentMethods,
        ]);
    }

    /**
     * Simulator mengirim webhook bertanda tangan ke endpoint /webhooks/payment
     * (diproses dengan alur yang sama seperti notifikasi gateway sungguhan).
     */
    public function sandboxSimulate(string $reference): RedirectResponse
    {
        [$payment, $booking] = $this->sandboxPayment($reference);
        $status  = $this->request->getPost('result') === 'paid' ? 'paid' : 'failed';
        $service = new PaymentService();
        /** @var SandboxGateway $gateway */
        $gateway = $service->gateway();
        $hook    = $gateway->buildWebhook($payment, $status);
        $result  = $service->handleWebhook($hook['body'], ['x-tiketin-signature' => $hook['signature']], $this->request->getIPAddress());

        $message = match ($result['result']) {
            'paid'         => ['success', 'Pembayaran berhasil! E-ticket sudah diterbitkan.'],
            'already_paid' => ['info', 'Pembayaran ini sudah diproses sebelumnya.'],
            'needs_refund' => ['warning', 'Pembayaran diterima tetapi booking sudah tidak aktif. Dana akan direfund oleh admin.'],
            'failed'       => ['error', 'Pembayaran gagal. Anda dapat mencoba metode lain sebelum batas waktu.'],
            default        => ['error', 'Pembayaran tidak dapat diproses (' . $result['result'] . ').'],
        };

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))->with($message[0], $message[1]);
    }

    private function sandboxPayment(string $reference): array
    {
        if (config('Tiketin')->paymentGateway !== 'sandbox' || ENVIRONMENT === 'production') {
            throw PageNotFoundException::forPageNotFound();
        }

        $payment = (new PaymentModel())->where('payment_reference', $reference)->first();
        $booking = $payment ? (new BookingModel())->withEvent()->where('bookings.id', $payment['booking_id'])->first() : null;
        if ($booking === null || (int) $booking['user_id'] !== (int) $this->user['id']) {
            throw PageNotFoundException::forPageNotFound();
        }

        return [$payment, $booking];
    }
}
