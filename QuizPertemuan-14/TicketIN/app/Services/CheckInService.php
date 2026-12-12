<?php

namespace App\Services;

use App\Models\EventModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Validasi QR Code saat check-in (FR-052 s.d. FR-060, PRD 11.4).
 */
class CheckInService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @param string   $input   hasil scan QR (token) atau kode tiket yang diketik manual
     * @param array    $officer user yang melakukan scan (dengan role_name)
     * @param int|null $eventId acara yang sedang dijaga petugas
     *
     * @return array{ok: bool, code: string, message: string, ticket?: array}
     */
    public function validate(string $input, array $officer, ?int $eventId = null): array
    {
        $input = QRCodeService::extractToken($input);
        if ($input === '' || strlen($input) > 100) {
            return $this->result(false, 'invalid', 'QR Code tidak valid.');
        }

        $tickets = new TicketService($this->db);
        $query   = $tickets->query();
        if (preg_match('/^[a-f0-9]{64}$/', $input)) {
            $query->where('e_tickets.qr_token', $input);
        } else {
            $query->where('e_tickets.ticket_code', strtoupper($input));
        }
        $ticket = $query->get()->getRowArray();

        if ($ticket === null) {
            return $this->result(false, 'not_found', 'Tiket tidak ditemukan / tidak asli.');
        }

        $accessible = (new EventModel())->accessibleIds($officer);
        if ($accessible !== null && ! in_array((int) $ticket['event_id'], $accessible, true)) {
            return $this->result(false, 'forbidden', 'Anda tidak ditugaskan untuk acara tiket ini.');
        }
        if ($eventId !== null && (int) $ticket['event_id'] !== $eventId) {
            return $this->reject($ticket, $officer, 'wrong_event', "Tiket ini untuk acara lain: {$ticket['event_name']}.");
        }
        if ($ticket['booking_status'] !== 'paid') {
            return $this->reject($ticket, $officer, 'unpaid', 'Pembayaran tiket belum terverifikasi.');
        }
        if ($ticket['status'] === 'cancelled') {
            return $this->reject($ticket, $officer, 'cancelled', 'Tiket telah dibatalkan.');
        }
        if ($ticket['status'] === 'used') {
            return $this->reject($ticket, $officer, 'used', 'Tiket sudah digunakan pada ' . date('d/m/Y H:i', strtotime($ticket['used_at'])) . '.');
        }

        // Check-in atomik: hanya satu petugas yang berhasil mengubah valid -> used.
        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();
        $this->db->table('e_tickets')->set(['status' => 'used', 'used_at' => $now, 'updated_at' => $now])
            ->where('id', $ticket['id'])->where('status', 'valid')->update();

        if ($this->db->affectedRows() !== 1) {
            $this->db->transRollback();

            return $this->reject($ticket, $officer, 'used', 'Tiket sudah digunakan.');
        }

        $this->db->table('check_ins')->insert([
            'e_ticket_id'  => $ticket['id'],
            'officer_id'   => $officer['id'],
            'event_id'     => $ticket['event_id'],
            'checkin_time' => $now,
            'status'       => 'success',
            'message'      => 'Check-in berhasil',
        ]);
        $this->db->transCommit();

        $ticket['status']  = 'used';
        $ticket['used_at'] = $now;

        return $this->result(true, 'success', 'Check-in berhasil. Selamat datang, ' . $ticket['attendee_name'] . '!', $ticket);
    }

    private function reject(array $ticket, array $officer, string $code, string $message): array
    {
        $this->db->table('check_ins')->insert([
            'e_ticket_id'  => $ticket['id'],
            'officer_id'   => $officer['id'],
            'event_id'     => $ticket['event_id'],
            'checkin_time' => date('Y-m-d H:i:s'),
            'status'       => 'rejected',
            'message'      => mb_substr($message, 0, 255),
        ]);

        return $this->result(false, $code, $message, $ticket);
    }

    private function result(bool $ok, string $code, string $message, ?array $ticket = null): array
    {
        $out = ['ok' => $ok, 'code' => $code, 'message' => $message];
        if ($ticket !== null) {
            $out['ticket'] = [
                'ticket_code'   => $ticket['ticket_code'],
                'attendee_name' => $ticket['attendee_name'],
                'ticket_name'   => $ticket['ticket_name'],
                'event_name'    => $ticket['event_name'],
                'booking_code'  => $ticket['booking_code'],
                'status'        => $ticket['status'],
                'used_at'       => $ticket['used_at'],
            ];
        }

        return $out;
    }
}
