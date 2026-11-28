<?php

namespace App\Livewire\Admin\Pages;

use App\Livewire\Admin\AdminComponent;
use App\Livewire\Admin\Forms\PageForm;
use App\Models\Page;
use App\Services\MediaStorage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;

#[Title('Page')]
class Edit extends AdminComponent
{
    use WithFileUploads;

    protected string $ability = 'pages';

    public PageForm $form;

    public $upload;

    public function mount(?Page $page = null): void
    {
        $this->form->setPage($page?->exists ? $page : null);
    }

    public function updatedUpload(MediaStorage $media): void
    {
        $this->validate(['upload' => MediaStorage::RULES]);
        $this->form->image = $media->store($this->upload, $this->form->title['ro'] ?? 'pagina');
        $this->upload = null;
    }

    public function save()
    {
        $isNew = ! $this->form->page;
        try {
            $page = $this->form->save($this->user());
        } catch (ValidationException $e) {
            $this->toast(__('Check the highlighted fields.'), 'error');
            throw $e;
        }
        $this->toast(__('Page saved.'));
        if ($isNew) {
            return $this->redirectRoute('admin.pages.edit', $page, navigate: true);
        }
    }

    public function render()
    {
        return view('livewire.admin.pages.edit');
    }
}
