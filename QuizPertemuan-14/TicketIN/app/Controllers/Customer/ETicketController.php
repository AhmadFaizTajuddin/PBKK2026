<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Services\QRCodeService;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

class ETicketController extends BaseController
{
    /** E-ticket milik customer (FR-048). */
    public function index(): string
    {
        $filter  = (string) $this->request->getGet('filter');
        $query   = (new TicketService())->query()->where('bookings.user_id', $this->user['id']);
        if ($filter === 'past') {
            $query->where('events.event_date <', date('Y-m-d'));
        } else {
            $query->where('events.event_date >=', date('Y-m-d'));
        }
        $tickets = $query->orderBy('events.event_date', $filter === 'past' ? 'DESC' : 'ASC')->orderBy('e_tickets.id')->get()->getResultArray();

        $qr = new QRCodeService();
        foreach ($tickets as &$t) {
            $t['qr'] = $t['status'] === 'valid' ? $qr->dataUri($t['qr_token'], 5) : null;
        }
        unset($t);

        return $this->render('customer/tickets', ['title' => 'Tiket Saya', 'tickets' => $tickets, 'filter' => $filter]);
    }

    /** Unduh satu e-ticket PDF (FR-049). */
    public function pdf(string $ticketCode): ResponseInterface
    {
        $ticket = (new TicketService())->query()
            ->where('e_tickets.ticket_code', $ticketCode)
            ->where('bookings.user_id', $this->user['id'])
            ->get()->getRowArray();
        if ($ticket === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->pdfResponse([$ticket], 'e-ticket-' . $ticket['ticket_code'] . '.pdf');
    }

    /** Unduh semua e-ticket dalam satu booking. */
    public function bookingPdf(string $bookingCode): ResponseInterface
    {
        $tickets = (new TicketService())->query()
            ->where('bookings.booking_code', $bookingCode)
            ->where('bookings.user_id', $this->user['id'])
            ->orderBy('e_tickets.id')->get()->getResultArray();
        if ($tickets === []) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->pdfResponse($tickets, 'e-ticket-' . $bookingCode . '.pdf');
    }

    private function pdfResponse(array $tickets, string $filename): ResponseInterface
    {
        // ?print=1 membuka PDF di tab browser agar langsung bisa dicetak.
        $inline = $this->request->getGet('print') === '1';
        $this->audit($inline ? 'eticket.printed' : 'eticket.downloaded', $filename);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"')
            ->setBody((new TicketService())->renderPdf($tickets));
    }
}
