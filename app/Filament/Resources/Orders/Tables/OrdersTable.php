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
                TextColumn::make('order_ref')
                    ->label('Order no.')
                    ->searchable(isIndividual: true, isGlobal: false)
                    ->weight('semibold')
                    ->color('primary')
                    ->icon('heroicon-m-printer')
                    ->iconPosition('after')
                    ->tooltip('Click to print the delivery address')
                    ->url(fn (Order $o) => route('admin.orders.labels', ['ids' => $o->id]))
                    ->openUrlInNewTab()
                    ->description(fn (Order $o) => ($o->placed_at ?? $o->created_at)?->format('d M Y, h:i A')),

                TextColumn::make('buyer_name')
                    ->label('Customer')
                    ->searchable(['buyer_name', 'buyer_mobile', 'buyer_email'], isIndividual: true, isGlobal: false)
                    ->state(fn (Order $o) => self::customer($o))
                    ->html()
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width:150px;max-width:210px']),

                TextColumn::make('shipping_address')
                    ->label('Shipping address')
                    ->state(fn (Order $o) => self::address($o))
                    ->html()
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width:170px;max-width:240px;font-size:13px;line-height:1.35']),

                TextColumn::make('order_details')
                    ->label('Order')
                    ->state(fn (Order $o) => self::details($o))
                    ->html()
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width:120px;max-width:170px;font-size:13px;line-height:1.35']),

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
                    ->description(fn (Order $o) => new HtmlString(
                        'Dispatch: '.e(ucfirst((string) $o->dispatch_status))
                        .(($c = $o->shipping_json['consignment'] ?? null) ? '<br>Consignment: '.e($c) : '')
                    )),

                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            ]);
    }

    public static function changeStatusAction(): Action
    {
        return Action::make('change_status')
            ->label('Change status')
            ->icon('heroicon-o-pencil-square')
            ->color('success')
            ->iconButton()
            ->tooltip('Change status')
            ->size('lg')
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

    private static function customer(Order $o): HtmlString
    {
        $alt = $o->shipping_json['alternate_mobile'] ?? null;

        return new HtmlString(
            '<strong>'.e($o->buyer_name).'</strong>'
            .'<div style="font-size:13px;opacity:.8;line-height:1.35">'.e((string) $o->buyer_mobile)
            .($alt ? ' · Alt '.e($alt) : '')
            .($o->buyer_email ? '<br><span style="word-break:break-all">'.e($o->buyer_email).'</span>' : '').'</div>'
        );
    }

    private static function details(Order $o): HtmlString
    {
        $rupees = fn (?int $p) => '₹'.number_format(intdiv((int) $p, 100));
        $rows = [];

        foreach ($o->items as $item) {
            $edition = $item->bookEdition?->edition_name ?? $item->item_description_snapshot;
            $rows[] = e(($edition ?: 'Book').' × '.$item->quantity).' · '.$rupees($item->unit_price_paise);
        }
        if ($o->discount_paise) {
            $rows[] = 'Discount −'.$rupees($o->discount_paise);
        }
        if ($o->shipping_paise) {
            $rows[] = 'Shipping '.$rupees($o->shipping_paise);
        }
        $rows[] = '<strong>Total '.$rupees($o->total_paise).'</strong>';
        $html = '<div>'.implode('</div><div>', $rows).'</div>';

        return new HtmlString($html);
    }
}
