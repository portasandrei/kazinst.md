<?php

namespace App\Livewire\Admin;

use App\Models\Redirect;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

#[Title('Redirectări')]
class Redirects extends AdminComponent
{
    use WithPagination;

    protected string $ability = 'admin';

    public string $from = '';

    public string $to = '';

    public int $code = 301;

    public function add(): void
    {
        $this->from = '/'.trim(parse_url($this->from, PHP_URL_PATH) ?? $this->from, '/');
        $this->validate([
            'from' => ['required', 'string', 'max:255', 'regex:#^/[^\s]*$#', Rule::unique('redirects', 'from')],
            'to' => ['required', 'string', 'max:255', 'regex:#^(/[^\s]*|https?://[^\s]+)$#', 'different:from'],
            'code' => ['required', Rule::in([301, 302])],
        ]);
        Redirect::create(['from' => $this->from, 'to' => $this->to, 'code' => $this->code]);
        Cache::forget('redirects');
        $this->reset('from', 'to');
        $this->toast('Redirectare adăugată.');
    }

    public function delete(int $id): void
    {
        Redirect::whereKey($id)->delete();
        Cache::forget('redirects');
    }

    public function render()
    {
        return view('livewire.admin.redirects', ['redirects' => Redirect::latest()->paginate(50)]);
    }
}
