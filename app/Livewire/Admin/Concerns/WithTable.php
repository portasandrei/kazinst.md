<?php

namespace App\Livewire\Admin\Concerns;

use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** Search + sortable columns + pagination + row selection for admin lists. */
trait WithTable
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $sortBy = '';

    #[Url(except: 'desc')]
    public string $sortDir = 'desc';

    public array $selected = [];

    public int $perPage = 25;

    /** Columns the user may sort by: [column => SQL expression]. */
    abstract protected function sortable(): array;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        if (! array_key_exists($column, $this->sortable())) {
            return;
        }
        $this->sortDir = $this->sortBy === $column && $this->sortDir === 'asc' ? 'desc' : 'asc';
        $this->sortBy = $column;
    }

    protected function applySort($query, string $default = 'id')
    {
        $columns = $this->sortable();
        $column = $columns[$this->sortBy] ?? $default;

        return $query->orderBy($column, $this->sortDir === 'asc' ? 'asc' : 'desc');
    }
}
