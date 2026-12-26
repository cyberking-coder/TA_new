<?php

namespace App\Support;

use App\Models\Book;
use App\Models\BookEdition;

// Price / edition / stock of a book's default edition, edited on the Book form.
class BookEditionForm
{
    public const STOCK = [
        'in_stock'  => 'In stock — ready to dispatch',
        'low_stock' => 'Low stock — order soon',
        'preorder'  => 'Backorder — dispatch within 2 weeks',
    ];

    public static function fill(Book $book): array
    {
        $e = $book->defaultEdition();

        return [
            '_edition_name'   => $e?->edition_name,
            '_price'          => $e ? self::rupees($e->price_paise) : null,
            '_stock_state'    => $e?->stock_state ?? 'in_stock',
            '_delivery_blurb' => $e?->delivery_blurb,
            '_shipping'       => self::rupees((int) $book->shipping_paise),
        ];
    }

    public static function save(Book $book, array $state): void
    {
        $shipping = self::paise(filled($state['_shipping'] ?? null) ? $state['_shipping'] : '0');
        if ($shipping !== null && (int) $book->shipping_paise !== $shipping) {
            $book->forceFill(['shipping_paise' => $shipping])->saveQuietly();
        }

        $paise = self::paise($state['_price'] ?? null);
        if ($paise === null) {
            return;
        }
        $data = [
            'edition_name'   => trim((string) ($state['_edition_name'] ?? '')) ?: (string) now()->year,
            'price_paise'    => $paise,
            'stock_state'    => array_key_exists($state['_stock_state'] ?? '', self::STOCK) ? $state['_stock_state'] : 'in_stock',
            'delivery_blurb' => trim((string) ($state['_delivery_blurb'] ?? '')) ?: null,
            'is_default'     => true,
        ];
        $edition = $book->defaultEdition();
        $edition ? $edition->update($data) : BookEdition::create(['book_id' => $book->id] + $data);
    }

    // "1499" or "1499.50" -> paise, without float rounding errors.
    public static function paise(mixed $value): ?int
    {
        $value = trim(str_replace([',', '₹', ' '], '', (string) $value));
        if (! preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/', $value, $m)) {
            return null;
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    public static function rupees(int $paise): string
    {
        return $paise % 100 === 0 ? (string) intdiv($paise, 100) : sprintf('%d.%02d', intdiv($paise, 100), $paise % 100);
    }
}
