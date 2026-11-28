<?php

namespace App\Livewire\Admin\Pages;

use App\Livewire\Admin\AdminComponent;
use App\Livewire\Admin\Concerns\WithTable;
use App\Models\Page;
use Livewire\Attributes\Title;

#[Title('Pagini')]
class Index extends AdminComponent
{
    use WithTable;

    protected string $ability = 'pages';

    protected function sortable(): array
    {
        return ['title' => 'slug', 'updated' => 'updated_at', 'status' => 'status'];
    }

    public function delete(int $id): void
    {
        $page = Page::findOrFail($id);
        if ($page->is_home) {
            $this->toast('Pagina principală nu poate fi ștearsă.', 'error');

            return;
        }
        $page->delete();
        $this->toast('Pagina a fost ștearsă.');
    }

    public function render()
    {
        $q = Page::with('editor')->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$this->search}%")->orWhere('slug', 'like', "%{$this->search}%")));

        return view('livewire.admin.pages.index', ['pages' => $this->applySort($q->orderByDesc('is_home'), 'updated_at')->paginate($this->perPage)]);
    }
}
