<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Illuminate\Database\Eloquent\Collection;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class OrdersTable
{
    public const PAYMENT_LABELS = [
        Order::PAY_PENDING  => 'Pending',
        Order::PAY_PAID     => 'Successful',
        Order::PAY_FAILED   => 'Rejected',
        Order::PAY_REFUNDED => 'Refunded',
    ];

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('items.bookEdition'))
            ->defaultSort('created_at', 'desc')
            ->searchable(false)
            ->striped()
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('sno')
                    ->label('S.No.')
                    ->rowIndex(),

                TextColumn::make('order_ref')
                    ->label('Order number')
                    ->searchable(isIndividual: true, isGlobal: false)
                    ->copyable()
                    ->weight('semibold')
                    ->color('primary'),

                TextColumn::make('buyer_name')
                    ->label('Full name')
                    ->searchable(isIndividual: true, isGlobal: false)
                    ->description(fn (Order $o) => $o->buyer_email)
                    ->wrap(),

                TextColumn::make('buyer_mobile')
                    ->label('Mobile')
                    ->searchable(isIndividual: true, isGlobal: false)
                    ->description(fn (Order $o) => ($alt = $o->shipping_json['alternate_mobile'] ?? null) ? 'Alt: '.$alt : null),

                TextColumn::make('shipping_address')
                    ->label('Shipping address')
                    ->state(fn (Order $o) => self::address($o))
                    ->html()
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width:220px']),

                TextColumn::make('order_details')
                    ->label('Order details')
                    ->state(fn (Order $o) => self::details($o))
                    ->html()
                    ->extraAttributes(['style' => 'min-width:170px']),

                TextColumn::make('payment_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => self::PAYMENT_LABELS[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state) => match ($state) {
                        Order::PAY_PAID => 'success',
                        Order::PAY_FAILED => 'danger',
                        Order::PAY_REFUNDED => 'warning',
                        default => 'gray',
                    })
                    ->description(fn (Order $o) => 'Dispatch: '.ucfirst((string) $o->dispatch_status)),

                TextColumn::make('consignment')
                    ->label('Consignment number')
                    ->state(fn (Order $o) => $o->shipping_json['consignment'] ?? null)
                    ->placeholder('—')
                    ->copyable(),

                TextColumn::make('created_at')
                    ->label('Date time')
                    ->state(fn (Order $o) => $o->placed_at ?? $o->created_at)
                    ->dateTime('d M Y, h:i A')
                    ->sortable(['created_at']),
            ])
            ->recordUrl(null)
            ->toolbarActions([
                BulkAction::make('print_labels')
                    ->label('Print address labels')
                    ->icon('heroicon-o-printer')
                    ->action(fn (Collection $records, $livewire) => $livewire->js(
                        'window.open('.json_encode(route('admin.orders.labels', ['ids' => $records->pluck('id')->implode(',')])).', "_blank")'
                    ))
                    ->deselectRecordsAfterCompletion(),
            ])
            ->recordActions([
                self::changeStatusAction(),
                Action::make('print_label')
                    ->label('Print address')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->button()
                    ->size('sm')
                    ->url(fn (Order $o) => route('admin.orders.labels', ['ids' => $o->id]))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function changeStatusAction(): Action
    {
        return Action::make('change_status')
            ->label('Change status')
            ->icon('heroicon-o-arrow-path')
            ->color('success')
            ->button()
            ->size('sm')
            ->modalHeading(fn (Order $o) => 'Change status — order '.$o->order_ref)
            ->fillForm(fn (Order $o) => [
                'payment_status'  => $o->payment_status,
                'dispatch_status' => $o->dispatch_status,
            ])
            ->schema([
                Select::make('payment_status')
                    ->label('Order status')
                    ->options(self::PAYMENT_LABELS)
                    ->required()
                    ->native(false),
                Select::make('dispatch_status')
                    ->label('Dispatch status')
                    ->options([
                        Order::DISPATCH_UNSHIPPED => 'Unshipped',
                        Order::DISPATCH_SHIPPED   => 'Shipped',
                        Order::DISPATCH_DELIVERED => 'Delivered',
                    ])
                    ->required()
                    ->native(false),
            ])
            ->action(function (Order $o, array $data) {
                $o->payment_status = $data['payment_status'];
                $o->dispatch_status = $data['dispatch_status'];
                if ($o->payment_status === Order::PAY_PAID && !$o->paid_at) {
                    $o->paid_at = now();
                }
                $o->save();
                Notification::make()->title('Status updated')->success()->send();
            });
    }

    public static function addressText(Order $o): string
    {
        $s = $o->shipping_json ?? [];
        $parts = array_filter([
            $s['line1'] ?? null,
            $s['line2'] ?? null,
            $s['city'] ?? null,
            trim(($s['state'] ?? '').' '.($s['pincode'] ?? '')),
        ], fn ($v) => filled($v));

        return implode(', ', $parts);
    }

    private static function address(Order $o): HtmlString
    {
        $s = $o->shipping_json ?? [];
        $lines = array_filter([
            $s['line1'] ?? null,
            $s['line2'] ?? null,
            $s['city'] ?? null,
            trim(($s['state'] ?? '').(filled($s['pincode'] ?? null) ? ' — '.$s['pincode'] : '')),
        ], fn ($v) => filled($v));

        return new HtmlString($lines ? implode('<br>', array_map('e', $lines)) : '<span style="opacity:.5">—</span>');
    }

    private static function details(Order $o): HtmlString
    {
        $rupees = fn (?int $p) => '₹'.number_format(intdiv((int) $p, 100));
        $rows = [];

        foreach ($o->items as $item) {
            $edition = $item->bookEdition?->edition_name ?? $item->item_description_snapshot;
            $rows[] = ['Edition', $edition ?: '—'];
            $rows[] = ['Quantity', (string) $item->quantity];
            $rows[] = ['Price', $rupees($item->unit_price_paise)];
        }

        if ($o->discount_paise) {
            $rows[] = ['Discount', '−'.$rupees($o->discount_paise)];
        }
        if ($o->shipping_paise) {
            $rows[] = ['Shipping', $rupees($o->shipping_paise)];
        }
        $rows[] = ['Final cost', $rupees($o->total_paise)];

        $html = '';
        foreach ($rows as [$k, $v]) {
            $html .= '<div><strong>'.e($k).':</strong> '.e((string) $v).'</div>';
        }

        return new HtmlString($html);
    }
}
