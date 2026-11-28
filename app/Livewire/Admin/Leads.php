<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\WithTable;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Title('Leads')]
class Leads extends AdminComponent
{
    use WithTable;

    protected string $ability = 'leads';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $source = '';

    public ?int $openId = null;

    public string $adminNote = '';

    protected function sortable(): array
    {
        return ['date' => 'created_at', 'status' => 'status'];
    }

    public function open(int $id): void
    {
        $this->openId = $id;
        $this->adminNote = (string) Lead::findOrFail($id)->admin_note;
    }

    public function updateLead(int $id, string $field, ?string $value): void
    {
        $rules = [
            'status' => ['required', Rule::in(array_keys(Lead::STATUSES))],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
        ];
        abort_unless(isset($rules[$field]), 422);
        validator(['v' => $value ?: null], ['v' => $rules[$field]])->validate();
        Lead::findOrFail($id)->update([$field => $value ?: null]);
        $this->toast(__('Lead updated.'));
    }

    public function saveNote(): void
    {
        $this->validate(['adminNote' => 'nullable|string|max:5000']);
        Lead::findOrFail($this->openId)->update(['admin_note' => $this->adminNote]);
        $this->toast(__('Note saved.'));
    }

    /** CSV export of the current filter (opens in Excel; UTF-8 BOM for diacritics). */
    public function export()
    {
        $rows = $this->query()->with(['product', 'assignee'])->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [__('Date'), __('Name'), __('Phone'), __('Type'), __('Message'), __('Product'), __('Source'), __('Status'), __('Assignee')]);
            foreach ($rows as $l) {
                // Prefix formula-like values so spreadsheets do not execute them (CSV injection).
                $safe = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : $v;
                fputcsv($out, array_map($safe, [$l->created_at->format('Y-m-d H:i'), $l->name, $l->phone, Lead::types()[$l->type] ?? $l->type,
                    $l->message, $l->product?->getTranslation('name', 'ro'), $l->source, Lead::statuses()[$l->status] ?? $l->status, $l->assignee?->name]));
            }
            fclose($out);
        }, 'leads-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query()
    {
        return Lead::query()
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->source, fn ($q) => $q->where('source', $this->source))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->search}%")
                ->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $this->search).'%')->orWhere('message', 'like', "%{$this->search}%")));
    }

    public function render()
    {
        return view('livewire.admin.leads', [
            'leads' => $this->applySort($this->query()->with(['product', 'assignee']), 'created_at')->paginate($this->perPage),
            'current' => $this->openId ? Lead::with(['product', 'chatMessages'])->find($this->openId) : null,
            'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
