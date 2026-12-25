<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function getSubheading(): ?string
    {
        return 'Book purchases from the public checkout. Use the tabs to switch between pending, successful and rejected orders.';
    }

    public function getTabs(): array
    {
        $count = fn (?string $status) => Order::query()
            ->when($status, fn (Builder $q) => $q->where('payment_status', $status))
            ->count();

        return [
            'pending' => Tab::make('Pending Orders')
                ->badge($count(Order::PAY_PENDING))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('payment_status', Order::PAY_PENDING)),
            'successful' => Tab::make('Successful Orders')
                ->badge($count(Order::PAY_PAID))
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('payment_status', Order::PAY_PAID)),
            'rejected' => Tab::make('Rejected Orders')
                ->badge($count(Order::PAY_FAILED))
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('payment_status', Order::PAY_FAILED)),
            'all' => Tab::make('All Orders')
                ->badge($count(null)),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'successful';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_excel')
                ->label('Download Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(fn () => $this->downloadCsv()),

        ];
    }

    // Exports whatever the active tab and column searches currently show.
    private function downloadCsv(): StreamedResponse
    {
        $query = $this->getFilteredTableQuery()->with('items.bookEdition')->reorder('created_at', 'desc');
        $tab = $this->activeTab ?: 'all';
        $filename = 'orders-'.$tab.'-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₹ and Indian scripts correctly
            fputcsv($out, ['S.No.', 'Order number', 'Full name', 'Email', 'Mobile', 'Alternate mobile',
                'Shipping address', 'Edition', 'Quantity', 'Price (INR)', 'Discount (INR)', 'Final cost (INR)',
                'Status', 'Dispatch', 'Consignment number', 'Date time']);

            $i = 0;
            $query->chunk(500, function ($orders) use ($out, &$i) {
                foreach ($orders as $o) {
                    $item = $o->items->first();
                    fputcsv($out, array_map([self::class, 'csvSafe'], [
                        ++$i,
                        $o->order_ref,
                        $o->buyer_name,
                        $o->buyer_email,
                        $o->buyer_mobile,
                        $o->shipping_json['alternate_mobile'] ?? '',
                        OrdersTable::addressText($o),
                        $item?->bookEdition?->edition_name ?? $item?->item_description_snapshot ?? '',
                        $o->items->sum('quantity'),
                        $item ? intdiv((int) $item->unit_price_paise, 100) : '',
                        intdiv((int) $o->discount_paise, 100),
                        intdiv((int) $o->total_paise, 100),
                        OrdersTable::PAYMENT_LABELS[$o->payment_status] ?? $o->payment_status,
                        ucfirst((string) $o->dispatch_status),
                        $o->shipping_json['consignment'] ?? '',
                        optional($o->placed_at ?? $o->created_at)->format('d-m-Y H:i'),
                    ]));
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Neutralise spreadsheet formula injection from buyer-entered text.
    public static function csvSafe(mixed $v): mixed
    {
        if (is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$v;
        }
        return $v;
    }
}
