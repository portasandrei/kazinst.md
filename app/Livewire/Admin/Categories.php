<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Forms\CategoryForm;
use App\Models\Category;
use App\Services\MediaStorage;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

#[Title('Categorii')]
class Categories extends AdminComponent
{
    use WithFileUploads;

    protected string $ability = 'categories';

    public CategoryForm $form;

    #[Url(as: 'id', except: null)]
    public ?int $editing = null;

    public bool $showForm = false;

    public $upload;

    public function mount(): void
    {
        $this->editing ? $this->edit($this->editing) : $this->form->setCategory(null);
    }

    public function edit(int $id): void
    {
        $this->form->setCategory(Category::findOrFail($id));
        $this->editing = $id;
        $this->showForm = true;
        $this->resetValidation();
    }

    public function create(?int $parentId = null): void
    {
        $this->form->setCategory(null);
        $this->form->parent_id = $parentId;
        $this->editing = null;
        $this->showForm = true;
        $this->resetValidation();
    }

    public function updatedUpload(MediaStorage $media): void
    {
        $this->validate(['upload' => MediaStorage::RULES]);
        $this->form->image = $media->store($this->upload, $this->form->name['ro'] ?? 'categorie');
        $this->upload = null;
    }

    public function save(): void
    {
        $cat = $this->form->save();
        $this->editing = $cat->id;
        $this->toast('Categoria a fost salvată.');
    }

    public function delete(): void
    {
        $cat = $this->form->category;
        if (! $cat) {
            return;
        }
        if ($cat->children()->exists() || DB::table('category_product')->where('category_id', $cat->id)->exists()) {
            $this->toast('Categoria are subcategorii sau produse. Mutați-le înainte de ștergere.', 'error');

            return;
        }
        $cat->delete();
        $this->create();
        $this->showForm = false;
        $this->toast('Categoria a fost ștearsă.');
    }

    public function render()
    {
        $counts = DB::table('category_product')->groupBy('category_id')->selectRaw('category_id, count(*) c')->pluck('c', 'category_id');

        return view('livewire.admin.categories', [
            'tree' => Category::orderBy('sort')->orderBy('id')->get()->groupBy(fn ($c) => (int) $c->parent_id),
            'counts' => $counts,
            'all' => Category::orderBy('parent_id')->orderBy('sort')->get(),
        ]);
    }
}
