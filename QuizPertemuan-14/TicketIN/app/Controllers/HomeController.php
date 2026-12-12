<?php

namespace App\Controllers;

use App\Models\BannerModel;
use App\Models\EventModel;

class HomeController extends BaseController
{
    public function index(): string
    {
        $upcoming = (new EventModel())->publicListing()->orderBy('events.event_date')->orderBy('events.start_time')->findAll(8);

        // Slider: banner dari admin; bila kosong pakai acara yang punya poster.
        $banners = (new BannerModel())->active();
        $featured = $banners === []
            ? (new EventModel())->publicListing()->where('events.poster IS NOT NULL', null, false)->orderBy('sold_qty', 'DESC')->findAll(4)
            : [];

        $categories = db_connect()->table('event_categories c')
            ->select('c.category_name, c.slug, COUNT(e.id) AS total')
            ->join('events e', 'e.category_id = c.id AND e.status = "published" AND e.deleted_at IS NULL AND e.event_date >= CURDATE()', 'left', false)
            ->where('c.deleted_at', null)
            ->groupBy('c.id')->orderBy('c.category_name')
            ->get()->getResultArray();

        return $this->render('public/home', [
            'title'      => 'Tiket acara, konser, seminar & festival',
            'banners'    => $banners,
            'featured'   => $featured,
            'upcoming'   => $upcoming,
            'popular'    => (new EventModel())->publicListing()->having('sold_qty >', 0)->orderBy('sold_qty', 'DESC')->findAll(5),
            'categories' => $categories,
        ]);
    }
}
