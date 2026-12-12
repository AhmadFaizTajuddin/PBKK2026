<?php

namespace App\Controllers\Admin;

use App\Models\BannerModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Banner halaman depan (slider). Khusus admin.
 */
class BannerController extends AdminBaseController
{
    protected const FIELD_LABELS = parent::FIELD_LABELS + [
        'title' => 'Judul', 'subtitle' => 'Subjudul', 'image' => 'Gambar', 'link_url' => 'Tautan',
        'button_label' => 'Label tombol', 'credit' => 'Kredit foto', 'sort_order' => 'Urutan',
    ];

    public function index(): string
    {
        return $this->render('admin/banners/index', [
            'title'   => 'Banner Beranda',
            'banners' => (new BannerModel())->orderBy('sort_order')->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    public function create(): RedirectResponse
    {
        return $this->save(null);
    }

    public function update(int $id): RedirectResponse
    {
        $this->find($id);

        return $this->save($id);
    }

    public function toggle(int $id): RedirectResponse
    {
        $banner = $this->find($id);
        (new BannerModel())->update($id, ['is_active' => $banner['is_active'] ? 0 : 1]);

        return redirect()->back()->with('success', 'Status banner diubah.');
    }

    public function delete(int $id): RedirectResponse
    {
        $banner = $this->find($id);
        (new BannerModel())->delete($id);
        $this->removeFile($banner['image']);
        $this->audit('banner.deleted', "Banner #{$id} dihapus");

        return redirect()->back()->with('success', 'Banner dihapus.');
    }

    private function save(?int $id): RedirectResponse
    {
        $rules = [
            'title'        => 'required|max_length[120]',
            'subtitle'     => 'permit_empty|max_length[255]',
            'link_url'     => 'permit_empty|max_length[255]',
            'button_label' => 'permit_empty|max_length[40]',
            'credit'       => 'permit_empty|max_length[150]',
            'sort_order'   => 'permit_empty|integer',
            'image'        => ($id ? 'permit_empty' : 'uploaded[image]') . '|is_image[image]|mime_in[image,image/jpeg,image/png,image/webp]|max_size[image,4096]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data               = $this->only(['title', 'subtitle', 'link_url', 'button_label', 'credit', 'sort_order']);
        $data['sort_order'] = (int) $data['sort_order'];
        $data['is_active']  = $this->request->getPost('is_active') ? 1 : 0;

        // Tautan hanya ke halaman internal (/events/...) atau URL http(s).
        if ($data['link_url'] !== '' && ! preg_match('#^(/|https?://)#i', $data['link_url'])) {
            $data['link_url'] = '/' . ltrim($data['link_url'], '/');
        }

        $file = $this->request->getFile('image');
        if ($file !== null && $file->isValid() && ! $file->hasMoved()) {
            $name = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();
            $file->move(FCPATH . 'uploads/banners', $name);
            $data['image'] = $name;
        }

        $model = new BannerModel();
        if ($id === null) {
            $model->insert($data);
        } else {
            $old = $model->find($id);
            $model->update($id, $data);
            if (isset($data['image'])) {
                $this->removeFile($old['image']);
            }
        }
        $this->audit('banner.saved', "Banner {$data['title']} disimpan");

        return redirect()->to(site_url('admin/banners'))->with('success', 'Banner disimpan.');
    }

    private function find(int $id): array
    {
        return (new BannerModel())->find($id) ?? throw PageNotFoundException::forPageNotFound();
    }

    private function removeFile(?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $name) && is_file(FCPATH . 'uploads/banners/' . $name)) {
            @unlink(FCPATH . 'uploads/banners/' . $name);
        }
    }
}
