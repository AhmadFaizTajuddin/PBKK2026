<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster',
        'event_date', 'start_time', 'end_time', 'venue', 'address', 'city', 'status',
    ];

    /**
     * Query dasar dengan kategori, organizer, harga mulai, dan sisa tiket.
     */
    public function withDetails(): self
    {
        $this->select('events.*, event_categories.category_name, event_categories.slug AS category_slug, users.name AS organizer_name')
            ->select('(SELECT MIN(tc.price) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL AND tc.status = "active") AS min_price', false)
            ->select('(SELECT COALESCE(SUM(tc.quota - tc.reserved_qty - tc.sold_qty),0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL AND tc.status = "active") AS available_qty', false)
            ->select('(SELECT COALESCE(SUM(tc.sold_qty),0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) AS sold_qty', false)
            ->join('event_categories', 'event_categories.id = events.category_id', 'left')
            ->join('users', 'users.id = events.organizer_id', 'left');

        return $this;
    }

    /**
     * Event yang tampil ke publik: published dan belum lewat.
     */
    public function publicListing(): self
    {
        return $this->withDetails()
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d'));
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        return $this->withDetails()->where('events.slug', $slug)->where('events.status', 'published')->first();
    }

    /**
     * Batasi query ke event milik organizer (data ownership).
     */
    public function scopeFor(array $user): self
    {
        if ($user['role_name'] === 'organizer') {
            $this->where('events.organizer_id', $user['id']);
        } elseif ($user['role_name'] === 'officer') {
            $this->whereIn('events.id', static function ($builder) use ($user) {
                return $builder->select('event_id')->from('event_officers')->where('officer_id', $user['id']);
            });
        }

        return $this;
    }

    /** Daftar id event yang dapat diakses user (null = semua). */
    public function accessibleIds(array $user): ?array
    {
        if ($user['role_name'] === 'admin') {
            return null;
        }

        $rows = $this->select('events.id')->scopeFor($user)->withDeleted()->findAll();

        return array_map('intval', array_column($rows, 'id')) ?: [0];
    }

    public function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        helper('text');
        $base = url_title(convert_accented_characters($name), '-', true) ?: 'event';
        $base = mb_substr($base, 0, 200);
        $slug = $base;
        $i    = 2;

        while (true) {
            $q = $this->withDeleted()->where('slug', $slug);
            if ($ignoreId !== null) {
                $q->where('id !=', $ignoreId);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
