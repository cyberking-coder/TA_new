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
use App\Models\Buyer;
use App\Support\BuyerPasswordLink;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
                    ->weight('semibold')
                    ->color('primary')
                    ->tooltip('Click to print the delivery address')
                    ->url(fn (Order $o) => route('admin.orders.labels', ['ids' => $o->id]))
                    ->openUrlInNewTab(),

                TextColumn::make('buyer_name')
                    ->label('Full name')
                    ->wrap()
                    ->description(fn (Order $o) => $o->buyer_email)
                    ->extraAttributes(['style' => 'min-width:120px;max-width:170px']),

                // Passwords are stored scrambled and can't be shown; this helps the buyer reset it.
                TextColumn::make('password')
                    ->label('Password')
                    ->state(fn (Order $o) => self::buyer($o) ? 'Reset password' : 'No sign-in yet')
                    ->badge()
                    ->icon(fn (Order $o) => self::buyer($o) ? 'heroicon-m-key' : null)
                    ->color(fn (Order $o) => self::buyer($o) ? 'warning' : 'gray')
                    ->action(self::passwordAction()),

                TextColumn::make('buyer_mobile')
                    ->label('Mobile')
                    ->description(fn (Order $o) => ($alt = $o->shipping_json['alternate_mobile'] ?? null) ? 'Alt: '.$alt : null),

                TextColumn::make('shipping_address')
                    ->label('Shipping address')
                    ->state(fn (Order $o) => self::address($o))
                    ->html()
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width:160px;max-width:220px;font-size:13px;line-height:1.4']),

                TextColumn::make('order_details')
                    ->label('Order details')
                    ->state(fn (Order $o) => self::details($o))
                    ->html()
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width:110px;font-size:13px;line-height:1.4']),

                TextColumn::make('change_status')
                    ->label('Change status')
                    ->state('Change status')
                    ->badge()
                    ->color('success')
                    ->icon('heroicon-m-arrow-path')
                    ->description(fn (Order $o) => new HtmlString(e(mb_strtoupper(self::PAYMENT_LABELS[$o->payment_status] ?? (string) $o->payment_status))
                        .'<br>'.e(ucfirst((string) $o->dispatch_status))))
                    ->action(self::changeStatusAction()),

                TextColumn::make('consignment')
                    ->label('Consignment number')
                    ->state(fn (Order $o) => ($o->shipping_json['consignment'] ?? null) ?: 'Add consignment')
                    ->badge()
                    ->color(fn (Order $o) => filled($o->shipping_json['consignment'] ?? null) ? 'gray' : 'success')
                    ->icon(fn (Order $o) => filled($o->shipping_json['consignment'] ?? null) ? 'heroicon-m-pencil' : 'heroicon-m-plus')
                    ->action(self::consignmentAction()),

                TextColumn::make('created_at')
                    ->label('Date time')
                    ->state(fn (Order $o) => $o->placed_at ?? $o->created_at)
                    ->formatStateUsing(fn ($state) => $state ? new HtmlString(e($state->format('d M Y')).'<br>'.e($state->format('h:i A'))) : null)
                    ->html()
                    ->sortable(['created_at']),
            ])
            ->filters([
                Filter::make('order_ref')
                    ->schema([TextInput::make('order_ref')->label('Search order number')->placeholder('Order number')])
                    ->query(fn (Builder $query, array $data) => $query->when(filled($data['order_ref'] ?? null),
                        fn ($q) => $q->where('order_ref', 'like', '%'.trim($data['order_ref']).'%')))
                    ->indicateUsing(fn (array $data) => filled($data['order_ref'] ?? null) ? 'Order: '.$data['order_ref'] : null),
                Filter::make('mobile')
                    ->schema([TextInput::make('mobile')->label('Search mobile number')->placeholder('Mobile number')])
                    ->query(fn (Builder $query, array $data) => $query->when(filled($data['mobile'] ?? null),
                        fn ($q) => $q->where('buyer_mobile', 'like', '%'.preg_replace('/\D/', '', $data['mobile']).'%')))
                    ->indicateUsing(fn (array $data) => filled($data['mobile'] ?? null) ? 'Mobile: '.$data['mobile'] : null),
                Filter::make('name')
                    ->schema([TextInput::make('name')->label('Search name')->placeholder('Name')])
                    ->query(fn (Builder $query, array $data) => $query->when(filled($data['name'] ?? null),
                        fn ($q) => $q->where('buyer_name', 'like', '%'.trim($data['name']).'%')))
                    ->indicateUsing(fn (array $data) => filled($data['name'] ?? null) ? 'Name: '.$data['name'] : null),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->deferFilters()
            ->filtersApplyAction(fn (Action $action) => $action->label('Search'))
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
            ->recordActions([]);
    }

    public static function changeStatusAction(): Action
    {
        return Action::make('change_status')
            ->label('Change status')
            ->icon('heroicon-o-pencil-square')
            ->color('success')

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

    private static array $buyers = [];

    private static function buyer(Order $o): ?Buyer
    {
        if (! array_key_exists($o->order_ref, self::$buyers)) {
            self::$buyers[$o->order_ref] = Buyer::query()->where('order_ref', $o->order_ref)->first();
        }

        return self::$buyers[$o->order_ref];
    }

    public static function passwordAction(): Action
    {
        return Action::make('reset_password')
            ->modalHeading(fn (Order $o) => 'Password — order '.$o->order_ref)
            ->modalDescription('For safety, passwords are stored scrambled, so nobody (not even the admin) can read them. Help the customer by sending a reset link, or set a new password and tell it to them.')
            ->modalSubmitActionLabel('Do it')
            ->visible(fn (Order $o) => (bool) self::buyer($o))
            ->schema([
                Radio::make('mode')
                    ->label('What do you want to do?')
                    ->options([
                        'link' => 'Email the customer a link to set a new password',
                        'set'  => 'Set a new password myself (I will tell the customer)',
                    ])
                    ->default('link')
                    ->live()
                    ->required(),
                TextInput::make('new_password')
                    ->label('New password')
                    ->default(fn () => Str::upper(Str::random(4)).'-'.random_int(1000, 9999))
                    ->minLength(8)
                    ->maxLength(72)
                    ->visible(fn ($get) => $get('mode') === 'set')
                    ->required(fn ($get) => $get('mode') === 'set')
                    ->helperText('Write it down now — it will not be shown again after saving.'),
            ])
            ->action(function (Order $o, array $data) {
                $buyer = self::buyer($o);
                if (! $buyer) {
                    return;
                }
                if (($data['mode'] ?? 'link') === 'set') {
                    $buyer->forceFill(['password_hash' => Hash::make($data['new_password'])])->save();
                    Notification::make()->success()->persistent()
                        ->title('New password set')
                        ->body('Sign-in: order '.$o->order_ref.' · password '.$data['new_password'].' — send this to the customer.')
                        ->send();

                    return;
                }
                BuyerPasswordLink::send($buyer)
                    ? Notification::make()->success()->title('Reset link emailed to '.$buyer->email)->send()
                    : Notification::make()->danger()->title('Could not send the email')->body('Check the customer has an email address and that mail is set up.')->send();
            });
    }

    public static function consignmentAction(): Action
    {
        return Action::make('consignment')
            ->modalHeading(fn (Order $o) => 'Consignment number — order '.$o->order_ref)
            ->fillForm(fn (Order $o) => ['consignment' => $o->shipping_json['consignment'] ?? null, 'mark_shipped' => true])
            ->schema([
                TextInput::make('consignment')->label('Consignment / tracking number')->maxLength(60),
                Checkbox::make('mark_shipped')->label('Mark the order as Shipped'),
            ])
            ->action(function (Order $o, array $data) {
                $ship = $o->shipping_json ?? [];
                $ship['consignment'] = filled($data['consignment'] ?? null) ? trim($data['consignment']) : null;
                $o->shipping_json = $ship;
                if (! empty($data['mark_shipped']) && $ship['consignment'] && $o->dispatch_status === Order::DISPATCH_UNSHIPPED) {
                    $o->dispatch_status = Order::DISPATCH_SHIPPED;
                }
                $o->save();
                Notification::make()->success()->title('Consignment saved')->send();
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
