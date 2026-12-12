<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentLogModel extends Model
{
    protected $table            = 'payment_logs';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $allowedFields    = ['payment_id', 'gateway_event_id', 'payload', 'signature_valid', 'result', 'ip_address', 'processed_at'];
    protected $updatedField     = '';
}
