<?php

namespace App\Models;

use CodeIgniter\Model;

class ETicketModel extends Model
{
    protected $table            = 'e_tickets';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $allowedFields    = ['booking_item_id', 'event_id', 'ticket_code', 'attendee_name', 'attendee_email', 'qr_token', 'status', 'issued_at', 'used_at'];

}
