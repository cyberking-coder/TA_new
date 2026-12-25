<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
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

            Action::make('upload_consignments')
                ->label('Upload Consignment CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalDescription('CSV with two columns: order number, consignment number. A header row is fine. Matching orders are marked Shipped.')
                ->schema([
                    FileUpload::make('csv')
                        ->label('CSV file')
                        ->disk('local')
                        ->directory('consignment-uploads')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->maxSize(2048)
                        ->required(),
                ])
                ->action(fn (array $data) => $this->importConsignments((string) $data['csv'])),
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

    private function importConsignments(string $path): void
    {
        $disk = Storage::disk('local');
        $updated = 0;
        $missing = [];

        try {
            $fh = fopen($disk->path($path), 'r');
            while (($row = fgetcsv($fh)) !== false) {
                $ref = trim((string) ($row[0] ?? ''));
                $num = trim((string) ($row[1] ?? ''));
                if ($ref === '' || $num === '' || stripos($ref, 'order') !== false) {
                    continue;
                }
                $order = Order::where('order_ref', $ref)->first();
                if (!$order) {
                    $missing[] = $ref;
                    continue;
                }
                OrdersTable::setConsignment($order, mb_substr($num, 0, 64));
                $updated++;
            }
            fclose($fh);
        } finally {
            $disk->delete($path);
        }

        Notification::make()
            ->title("Consignments saved for {$updated} order(s)")
            ->body($missing ? 'Not found: '.implode(', ', array_slice($missing, 0, 10)).(count($missing) > 10 ? ' …' : '') : null)
            ->status($missing ? 'warning' : 'success')
            ->send();
    }
}
