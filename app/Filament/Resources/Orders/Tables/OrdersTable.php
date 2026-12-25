<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
            ->recordActions([
                self::changeStatusAction(),
                self::consignmentAction(),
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

    public static function consignmentAction(): Action
    {
        return Action::make('consignment')
            ->label(fn (Order $o) => empty($o->shipping_json['consignment']) ? 'Add consignment' : 'Edit consignment')
            ->icon('heroicon-o-truck')
            ->color('info')
            ->button()
            ->size('sm')
            ->modalHeading(fn (Order $o) => 'Consignment — order '.$o->order_ref)
            ->fillForm(fn (Order $o) => ['consignment' => $o->shipping_json['consignment'] ?? ''])
            ->schema([
                TextInput::make('consignment')
                    ->label('Consignment / tracking number')
                    ->maxLength(64)
                    ->helperText('Leave empty to remove. Saving a number marks the order as Shipped.'),
            ])
            ->action(function (Order $o, array $data) {
                self::setConsignment($o, trim((string) ($data['consignment'] ?? '')));
                Notification::make()->title('Consignment saved')->success()->send();
            });
    }

    public static function setConsignment(Order $o, string $number): void
    {
        $ship = $o->shipping_json ?? [];
        if ($number === '') {
            unset($ship['consignment']);
        } else {
            $ship['consignment'] = $number;
            if ($o->dispatch_status === Order::DISPATCH_UNSHIPPED) {
                $o->dispatch_status = Order::DISPATCH_SHIPPED;
            }
        }
        $o->shipping_json = $ship;
        $o->save();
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
