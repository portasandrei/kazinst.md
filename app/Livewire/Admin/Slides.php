<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Forms\Concerns\HandlesTranslations;
use App\Models\Slide;
use App\Services\MediaStorage;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;

/** Home page header slider: add, edit, reorder, toggle and delete slides. */
#[Title('Slider')]
class Slides extends AdminComponent
{
    use HandlesTranslations;
    use WithFileUploads;

    protected string $ability = 'slides';

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public $upload;

    public ?string $image = null;

    public array $title = [];

    public array $subtitle = [];

    public array $button_label = [];

    public array $image_alt = [];

    public string $link = '';

    public bool $is_active = true;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $slide = Slide::findOrFail($id);
        $this->resetForm();
        $this->editingId = $slide->id;
        $this->image = $slide->image;
        foreach ($slide->translatable as $field) {
            $this->{$field} = $this->translations($slide, $field);
        }
        $this->link = (string) $slide->link;
        $this->is_active = $slide->is_active;
        $this->showForm = true;
    }

    public function updatedUpload(MediaStorage $media): void
    {
        $this->validate(['upload' => MediaStorage::RULES]);
        // Cropped to the slider's proportions, so any image fits the banner on phones and computers.
        $this->image = $media->storeCropped($this->upload, Slide::RATIO[0], Slide::RATIO[1], 2400, 'slide-'.($this->title['ro'] ?? ''));
        $this->upload = null;
    }

    public function save(): void
    {
        $this->validate([
            'image' => ['required', 'string', 'max:255'],
            ...self::trRules('title', false, 120),
            ...self::trRules('subtitle', false, 240),
            ...self::trRules('button_label', false, 40),
            ...self::trRules('image_alt', false, 160),
            'link' => ['nullable', 'string', 'max:255', 'regex:#^(/[^\s]*|https?://[^\s]+)$#'],
            'is_active' => ['boolean'],
        ], [], ['image' => 'imagine', 'link' => 'link']);

        $data = [
            'image' => $this->image,
            'title' => $this->plain($this->title) ?: null,
            'subtitle' => $this->plain($this->subtitle) ?: null,
            'button_label' => $this->plain($this->button_label) ?: null,
            'image_alt' => $this->plain($this->image_alt) ?: null,
            'link' => $this->link ?: null,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            Slide::findOrFail($this->editingId)->update($data);
        } else {
            Slide::create($data + ['sort' => (int) Slide::max('sort') + 1]);
        }

        $this->showForm = false;
        $this->toast(__('Slide saved.'));
    }

    public function toggle(int $id): void
    {
        $slide = Slide::findOrFail($id);
        $slide->update(['is_active' => ! $slide->is_active]);
    }

    /** Swap a slide with its neighbour in the given direction (-1 up, 1 down). */
    public function move(int $id, int $direction): void
    {
        $ids = Slide::orderBy('sort')->orderBy('id')->pluck('id')->all();
        $from = array_search($id, $ids, true);
        $to = $from === false ? false : $from + ($direction < 0 ? -1 : 1);
        if ($from === false || ! isset($ids[$to])) {
            return;
        }
        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

        DB::transaction(function () use ($ids) {
            foreach ($ids as $sort => $slideId) {
                Slide::whereKey($slideId)->first()?->update(['sort' => $sort]);
            }
        });
    }

    public function delete(int $id): void
    {
        Slide::findOrFail($id)->delete();
        $this->toast(__('Slide deleted.'));
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'upload', 'image', 'link', 'is_active');
        foreach (['title', 'subtitle', 'button_label', 'image_alt'] as $field) {
            $this->{$field} = $this->translations(null, $field);
        }
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.slides', ['slides' => Slide::orderBy('sort')->orderBy('id')->get()]);
    }
}
