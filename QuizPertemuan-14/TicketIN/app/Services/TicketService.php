<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Penerbitan e-ticket (FR-045 s.d. FR-051).
 */
class TicketService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Menerbitkan satu e-ticket per kuantitas. Idempotent: bila tiket sudah ada, tidak dibuat ulang.
     * Dipanggil di dalam transaksi pembayaran.
     *
     * @return int jumlah tiket yang baru diterbitkan
     */
    public function issueForBooking(int $bookingId): int
    {
        $booking = $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        $items   = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
        $now     = date('Y-m-d H:i:s');
        $issued  = 0;

        foreach ($items as $item) {
            $existing = $this->db->table('e_tickets')->where('booking_item_id', $item['id'])->countAllResults();
            $names    = json_decode((string) $item['attendees'], true) ?: [];

            for ($i = $existing; $i < (int) $item['quantity']; $i++) {
                $name = trim((string) ($names[$i] ?? '')) ?: $booking['customer_name'];

                $this->db->table('e_tickets')->insert([
                    'booking_item_id' => $item['id'],
                    'event_id'        => $booking['event_id'],
                    'ticket_code'     => $this->uniqueValue('ticket_code', static fn () => 'TIX-' . strtoupper(bin2hex(random_bytes(5)))),
                    'attendee_name'   => $name,
                    'attendee_email'  => $booking['customer_email'],
                    'qr_token'        => $this->uniqueValue('qr_token', static fn () => bin2hex(random_bytes(32))),
                    'status'          => 'valid',
                    'issued_at'       => $now,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $issued++;
            }
        }

        return $issued;
    }

    private function uniqueValue(string $column, callable $generator): string
    {
        do {
            $value = $generator();
        } while ($this->db->table('e_tickets')->where($column, $value)->countAllResults() > 0);

        return $value;
    }

    /**
     * Query e-ticket lengkap dengan informasi booking dan acara.
     */
    public function query()
    {
        return $this->db->table('e_tickets')
            ->select('e_tickets.*, booking_items.ticket_name, booking_items.booking_id, bookings.booking_code, bookings.user_id, bookings.status AS booking_status, bookings.customer_name, events.event_name, events.slug AS event_slug, events.event_date, events.start_time, events.end_time, events.venue, events.address, events.city, events.organizer_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = e_tickets.event_id');
    }

    /** @return list<array> */
    public function forBooking(int $bookingId): array
    {
        return $this->query()->where('bookings.id', $bookingId)->orderBy('e_tickets.id')->get()->getResultArray();
    }

    /**
     * Membuat PDF e-ticket (FR-049). Bisa satu tiket atau semua tiket dalam booking.
     *
     * @param list<array> $tickets
     */
    public function renderPdf(array $tickets): string
    {
        $qr = new QRCodeService();
        foreach ($tickets as &$t) {
            $t['qr'] = $qr->dataUri($t['qr_token'], 5);
        }
        unset($t);

        $html = view('pdf/eticket', ['tickets' => $tickets]);

        $options = new \Dompdf\Options();
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setChroot(FCPATH);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Kirim e-ticket via email (FR-050). Gagal kirim tidak menggagalkan transaksi.
     */
    public function emailTickets(int $bookingId): bool
    {
        $tickets = $this->forBooking($bookingId);
        if ($tickets === [] || ! config('Tiketin')->emailTickets) {
            return false;
        }

        $booking = $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        $email   = service('email');
        $from    = config('Email')->fromEmail ?: 'no-reply@tiketin.local';

        try {
            $email->setFrom($from, config('Email')->fromName ?: 'TIKETIN');
            $email->setTo($booking['customer_email']);
            $email->setSubject('E-Ticket ' . $tickets[0]['event_name'] . ' - ' . $booking['booking_code']);
            $email->setMessage(view('emails/eticket', ['booking' => $booking, 'tickets' => $tickets]));
            $email->setMailType('html');
            $email->attach($this->renderPdf($tickets), 'attachment', 'e-ticket-' . $booking['booking_code'] . '.pdf', 'application/pdf');

            $sent = $email->send(false);
            if (! $sent) {
                log_message('warning', 'Email e-ticket gagal dikirim untuk booking {code}', ['code' => $booking['booking_code']]);
            }

            return $sent;
        } catch (\Throwable $e) {
            log_message('error', 'Email e-ticket error: {msg}', ['msg' => $e->getMessage()]);

            return false;
        }
    }
}
