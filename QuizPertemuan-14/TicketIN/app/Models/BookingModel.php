<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table         = 'bookings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_code', 'user_id', 'event_id', 'booking_date', 'customer_name', 'customer_email',
        'customer_phone', 'subtotal', 'admin_fee', 'discount', 'total_amount', 'status', 'expired_at', 'paid_at',
    ];

    public function withEvent(): self
    {
        $this->select('bookings.*, events.event_name, events.slug AS event_slug, events.event_date, events.start_time, events.end_time, events.venue, events.address, events.poster, events.organizer_id')
            ->join('events', 'events.id = bookings.event_id');

        return $this;
    }

    public function findByCode(string $code): ?array
    {
        return $this->withEvent()->where('bookings.booking_code', $code)->first();
    }
}
