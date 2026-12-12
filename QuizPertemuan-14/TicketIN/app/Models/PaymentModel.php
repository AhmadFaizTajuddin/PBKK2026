<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table            = 'payments';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $allowedFields    = ['booking_id', 'payment_reference', 'gateway', 'payment_method', 'amount', 'payment_status', 'checkout_url', 'gateway_reference', 'verified_by', 'notes', 'paid_at'];

}
