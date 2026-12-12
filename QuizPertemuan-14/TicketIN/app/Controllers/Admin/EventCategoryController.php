<?php

namespace App\Controllers\Admin;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use CodeIgniter\HTTP\RedirectResponse;

class EventCategoryController extends AdminBaseController
{
    public function index(): string
    {
        $categories = (new EventCategoryModel())
            ->select('event_categories.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = event_categories.id AND e.deleted_at IS NULL) AS event_count', false)
            ->orderBy('category_name')->findAll();

        return $this->render('admin/categories/index', ['title' => 'Kategori Acara', 'categories' => $categories]);
    }

    public function create(): RedirectResponse
    {
        return $this->save(null);
    }

    public function update(int $id): RedirectResponse
    {
        return $this->save($id);
    }

    public function delete(int $id): RedirectResponse
    {
        if ((new EventModel())->where('category_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kategori masih dipakai oleh acara.');
        }
        (new EventCategoryModel())->delete($id);
        $this->audit('category.deleted', "Kategori acara #{$id} dihapus");

        return redirect()->back()->with('success', 'Kategori dihapus.');
    }

    private function save(?int $id): RedirectResponse
    {
        $rules = [
            'category_name' => 'required|max_length[100]|is_unique[event_categories.category_name,id,' . ($id ?? 0) . ']',
            'description'   => 'permit_empty|max_length[255]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data         = $this->only(['category_name', 'description']);
        $data['slug'] = url_title($data['category_name'], '-', true);
        $model        = new EventCategoryModel();
        if ($model->withDeleted()->where('slug', $data['slug'])->where('id !=', $id ?? 0)->countAllResults() > 0) {
            $data['slug'] .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        }
        $id === null ? $model->insert($data) : $model->update($id, $data);
        $this->audit('category.saved', "Kategori acara {$data['category_name']} disimpan");

        return redirect()->back()->with('success', 'Kategori disimpan.');
    }
}
