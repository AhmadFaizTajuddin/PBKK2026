<?php

namespace App\Models;

use CodeIgniter\Model;

class BannerModel extends Model
{
    protected $table         = 'banners';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['title', 'subtitle', 'image', 'link_url', 'button_label', 'credit', 'sort_order', 'is_active'];

    /** @return list<array> */
    public function active(): array
    {
        return $this->where('is_active', 1)->orderBy('sort_order')->orderBy('id', 'DESC')->findAll(6);
    }
}
