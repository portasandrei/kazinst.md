<?php

namespace App\Livewire\Admin;

use App\Models\MenuItem;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Title;

#[Title('Meniuri')]
class Menus extends AdminComponent
{
    protected string $ability = 'menus';

    public string $location = 'main';

    /** @var array<int, array{id: ?int, label: array, url: string, child: bool}> child = sub-item of the nearest top-level item above */
    public array $items = [];

    public function mount(): void
    {
        $this->load();
    }

    public function updatedLocation(): void
    {
        abort_unless(array_key_exists($this->location, MenuItem::LOCATIONS), 422);
        $this->load();
    }

    private function load(): void
    {
        $this->items = MenuItem::where('location', $this->location)->orderBy('sort')->get()
            ->map(fn ($m) => ['id' => $m->id, 'label' => array_merge(['ro' => '', 'ru' => ''], $m->getTranslations('label')), 'url' => $m->url, 'child' => (bool) $m->parent_id])->all();
    }

    public function add(): void
    {
        $this->items[] = ['id' => null, 'label' => ['ro' => '', 'ru' => ''], 'url' => '/', 'child' => false];
    }

    public function remove(int $i): void
    {
        unset($this->items[$i]);
        $this->items = array_values($this->items);
    }

    public function move(int $i, int $dir): void
    {
        $to = $i + $dir;
        if (isset($this->items[$i], $this->items[$to])) {
            [$this->items[$i], $this->items[$to]] = [$this->items[$to], $this->items[$i]];
        }
    }

    /** Makes an item a sub-item of the item above (or a top-level item again). */
    public function indent(int $i): void
    {
        if (isset($this->items[$i])) {
            $this->items[$i]['child'] = $i > 0 && ! $this->items[$i]['child'];
        }
    }

    public function save(): void
    {
        $this->validate([
            'items' => 'array|max:30',
            'items.*.label.ro' => 'required|string|max:60',
            'items.*.label.ru' => 'nullable|string|max:60',
            // Internal path or absolute http(s) URL only (no javascript: etc.).
            'items.*.url' => ['required', 'string', 'max:255', 'regex:#^(/[^\s]*|https?://[^\s]+)$#'],
            'items.*.child' => 'boolean',
        ]);
        MenuItem::where('location', $this->location)->delete();
        $parent = null;
        foreach ($this->items as $i => $item) {
            // One level only: a sub-item hangs under the last top-level item; the first item is always top-level.
            $isChild = ! empty($item['child']) && $parent;
            $saved = MenuItem::create(['location' => $this->location, 'parent_id' => $isChild ? $parent->id : null,
                'label' => array_filter($item['label']), 'url' => $item['url'], 'sort' => $i]);
            $parent = $isChild ? $parent : $saved;
        }
        Cache::forget("menu:{$this->location}");
        $this->load();
        $this->toast('Meniul a fost salvat.');
    }

    public function render()
    {
        return view('livewire.admin.menus', ['locations' => MenuItem::LOCATIONS]);
    }
}
