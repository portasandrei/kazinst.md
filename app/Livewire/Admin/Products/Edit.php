<?php

namespace App\Livewire\Admin\Products;

use App\Livewire\Admin\AdminComponent;
use App\Livewire\Admin\Forms\ProductForm;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\Product;
use App\Services\MediaStorage;
use App\Services\StockService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;

#[Title('Produs')]
class Edit extends AdminComponent
{
    use WithFileUploads;

    protected string $ability = 'products.content';

    public ProductForm $form;

    public string $tab = 'general';

    public $upload;

    public array $galleryUploads = [];

    public string $linkSearch = '';

    public string $linkType = 'related';

    public function mount(?Product $product = null): void
    {
        if (! $product?->exists) {
            $this->authorizeAbility('products');
            $product = null;
        }
        $this->form->setProduct($product?->load(['specs', 'images']));
    }

    #[Computed]
    public function canEditCommerce(): bool
    {
        return (bool) $this->user()?->hasAbility('products');
    }

    public function updatedUpload(MediaStorage $media): void
    {
        $this->authorizeAbility('products');
        $this->validate(['upload' => MediaStorage::RULES]);
        $this->form->image = $media->store($this->upload, $this->form->name['ro'] ?? '');
        $this->upload = null;
    }

    public function updatedGalleryUploads(MediaStorage $media): void
    {
        $this->authorizeAbility('products');
        $this->validate(['galleryUploads' => 'array|max:10', 'galleryUploads.*' => MediaStorage::RULES]);
        foreach ($this->galleryUploads as $file) {
            $this->form->gallery[] = ['path' => $media->store($file, $this->form->name['ro'] ?? ''), 'alt' => ['ro' => '', 'ru' => '']];
        }
        $this->galleryUploads = [];
    }

    public function removeGallery(int $index): void
    {
        unset($this->form->gallery[$index]);
        $this->form->gallery = array_values($this->form->gallery);
    }

    public function moveGallery(int $index, int $dir): void
    {
        $g = $this->form->gallery;
        $to = $index + $dir;
        if (isset($g[$index], $g[$to])) {
            [$g[$index], $g[$to]] = [$g[$to], $g[$index]];
            $this->form->gallery = $g;
        }
    }

    public function makeMain(int $index): void
    {
        $path = $this->form->gallery[$index]['path'] ?? null;
        if ($path) {
            $old = $this->form->image;
            $this->form->gallery[$index]['path'] = $old ?? $path;
            $this->form->image = $path;
            if (! $old) {
                $this->removeGallery($index);
            }
        }
    }

    public function addSpec(): void
    {
        $this->form->specs[] = ['name' => ['ro' => '', 'ru' => ''], 'value' => ['ro' => '', 'ru' => '']];
    }

    public function removeSpec(int $i): void
    {
        unset($this->form->specs[$i]);
        $this->form->specs = array_values($this->form->specs);
    }

    public function addLink(int $id): void
    {
        $list = $this->form->{$this->linkType};
        if (! in_array($id, $list, true) && $id !== $this->form->product?->id) {
            $this->form->{$this->linkType} = [...$list, $id];
        }
        $this->linkSearch = '';
    }

    public function removeLink(string $type, int $id): void
    {
        if (in_array($type, ['related', 'upsell', 'cross_sell'], true)) {
            $this->form->{$type} = array_values(array_diff($this->form->{$type}, [$id]));
        }
    }

    public function save(StockService $stock)
    {
        $isNew = ! $this->form->product;
        try {
            $product = $this->form->save($this->user(), $stock);
        } catch (ValidationException $e) {
            $this->toast('Verificați câmpurile marcate.', 'error');
            throw $e;
        }
        $this->toast('Produsul a fost salvat.');

        if ($isNew) {
            return $this->redirectRoute('admin.products.edit', $product, navigate: true);
        }
    }

    public function render()
    {
        $linked = collect(['related', 'upsell', 'cross_sell'])->mapWithKeys(fn ($t) => [
            $t => Product::whereIn('id', $this->form->{$t})->get(['id', 'name', 'sku', 'image', 'price'])->sortBy(fn ($p) => array_search($p->id, $this->form->{$t}))->values(),
        ]);
        $suggestions = mb_strlen($this->linkSearch) >= 2
            ? Product::search($this->linkSearch)->limit(8)->get(['id', 'name', 'sku', 'image', 'price']) : collect();

        return view('livewire.admin.products.edit', [
            'categoryTree' => Category::orderBy('sort')->orderBy('id')->get()->groupBy('parent_id'),
            'attributeList' => Attribute::with('values')->orderBy('sort')->get(),
            'linked' => $linked,
            'suggestions' => $suggestions,
            'baseUrl' => $this->form->product ? dirname($this->form->product->url('ro')).'/' : url('produs').'/',
        ]);
    }
}
