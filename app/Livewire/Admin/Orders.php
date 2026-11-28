<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\WithTable;
use App\Models\Order;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Title('Orders')]
class Orders extends AdminComponent
{
    use WithTable;

    protected string $ability = 'orders';

    #[Url(except: '')]
    public string $status = '';

    public ?int $openId = null;

    public string $adminNote = '';

    protected function sortable(): array
    {
        return ['date' => 'created_at', 'total' => 'total'];
    }

    public function open(int $id): void
    {
        $this->openId = $id;
        $this->adminNote = (string) Order::findOrFail($id)->admin_note;
    }

    public function setStatus(int $id, string $status): void
    {
        validator(['s' => $status], ['s' => Rule::in(array_keys(Order::STATUSES))])->validate();
        Order::findOrFail($id)->update(['status' => $status]);
        $this->toast(__('Status updated.'));
    }

    /**
     * Deletes an order and its lines. With $restock, the quantities go back to products whose stock
     * is managed (logged in the stock history) and the sales counters are lowered.
     */
    public function delete(int $id, bool $restock, StockService $stock): void
    {
        $order = Order::with('items.product')->findOrFail($id);

        DB::transaction(function () use ($order, $restock, $stock) {
            if ($restock) {
                foreach ($order->items as $item) {
                    $product = $item->product;
                    if (! $product) {
                        continue;
                    }
                    if ($product->manage_stock && $product->stock_qty !== null) {
                        $stock->adjust($product, (int) $item->qty, $this->user(), 'order_deleted', $order->number);
                    }
                    $product->forceFill(['total_sales' => max(0, (int) $product->total_sales - (int) $item->qty)])->save();
                }
            }
            $order->delete();
        });

        if ($this->openId === $id) {
            $this->openId = null;
        }
        $this->toast(__('Order :number deleted.', ['number' => $order->number]));
    }

    public function saveNote(): void
    {
        $this->validate(['adminNote' => 'nullable|string|max:5000']);
        Order::findOrFail($this->openId)->update(['admin_note' => $this->adminNote]);
        $this->toast(__('Note saved.'));
    }

    public function render()
    {
        $q = Order::withCount('items')
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', "%{$this->search}%")
                ->orWhere('customer_name', 'like', "%{$this->search}%")->orWhere('customer_phone', 'like', '%'.preg_replace('/\D/', '', $this->search).'%')));

        return view('livewire.admin.orders', [
            'orders' => $this->applySort($q, 'created_at')->paginate($this->perPage),
            'current' => $this->openId ? Order::with('items.product')->find($this->openId) : null,
        ]);
    }
}
