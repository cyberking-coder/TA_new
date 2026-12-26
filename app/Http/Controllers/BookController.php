<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Review;
use App\Support\SyntheticFixtures;

class BookController extends Controller
{
    public function show(string $slug)
    {
        $book = Book::query()->with('editions', 'reviews')->where('slug', $slug)->first();

        if ($book && $book->status !== Book::STATUS_PUBLISHED) {
            abort(404);
        }

        if (!$book) {
            $fixture = SyntheticFixtures::findBook($slug);
            abort_unless($fixture, 404);
            return view('books.show', [
                'title' => $fixture['title'].' — Edition '.$fixture['edition'].' — Territorial Army exam guide',
                'description' => $fixture['title'].' — Edition '.$fixture['edition'].'. Visible INR price, delivery, study-access terms and moderated reviews.',
                'canonical' => url()->current(),
                'book' => $fixture,
                'jsonLd' => self::productJsonLd($fixture['title'], $fixture['edition'], $fixture['price_inr'], url()->current()),
            ]);
        }

        $edition = $book->defaultEdition();
        $priceInr = $edition ? intdiv($edition->price_paise, 100) : 0;

        // Only approved reviews are visible — pending/rejected stay in the admin queue.
        $reviews = $book->reviews()->approved()->latest()->limit(6)->get()
            ->map(fn (Review $r) => [
                'name' => $r->author_name,
                'place' => $r->locationLabel(),
                'rating' => $r->rating,
                'body' => $r->body,
            ])->all();

        // Rating summary over every approved review (not just the 6 shown).
        $ratings = $book->reviews()->approved()->pluck('rating')->map(fn ($r) => (int) $r);
        $ratingCount = $ratings->count();
        $ratingAvg = $ratingCount ? round($ratings->avg(), 1) : null;
        $ratingBars = [];
        foreach ([5, 4, 3, 2, 1] as $star) {
            $n = $ratings->filter(fn ($r) => $r === $star)->count();
            $ratingBars[$star] = ['count' => $n, 'pct' => $ratingCount ? (int) round($n * 100 / $ratingCount) : 0];
        }
        $shippingInr = intdiv((int) $book->shipping_paise, 100);
        $summary = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(
            preg_replace('/<\/p>.*$/s', '', (string) $book->description) // first paragraph only
        )))), 260);

        $cover = $book->cover_path
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($book->cover_path)
            : null;

        $viewBook = [
            'slug' => $book->slug,
            'title' => $book->title,
            'author' => $book->author ?? 'Publisher',
            'description' => $book->description,
            'edition' => $edition?->edition_name ?? '',
            'price_inr' => $priceInr,
            'shipping_inr' => $shippingInr,
            'cover_url' => $cover,
            'stock_state' => $edition?->stock_state ?? 'in_stock',
            'included' => [
                ['icon' => 'book', 'title' => 'Printed book', 'body' => 'Delivered to your door anywhere in India.'],
                ['icon' => 'file', 'title' => 'Study PDFs', 'body' => 'Buyer-only study material, unlocked after your order.'],
                ['icon' => 'check', 'title' => 'Solved previous papers', 'body' => 'Worked answers you can check yourself against.'],
                ['icon' => 'target', 'title' => 'Latest syllabus', 'body' => 'Every topic of the current written exam, with model answers.'],
            ],
            'why' => [
                ['title' => 'Written for TA candidates', 'body' => 'Explanations pitched at the TA exam, not generic competitive-exam prep.'],
                ['title' => 'Follows the official syllabus', 'body' => 'Each section maps to the Territorial Army written paper.'],
                ['title' => 'Checked every edition', 'body' => 'Mistakes reported by readers are fixed before each reprint.'],
            ],
            'delivery_blurb' => $edition?->delivery_blurb ?: 'Dispatched within 2–4 working days. You get the tracking details by SMS/e-mail, and study PDFs unlock as soon as your payment is confirmed.',
            'specs' => [
                'Edition' => $edition?->edition_name ?: '—',
                'Author' => $book->author ?: 'Publisher',
                'Format' => 'Paperback',
                'Language' => 'English',
                'Delivery' => 'All India · 2–4 working days',
                'Shipping' => $shippingInr > 0 ? '₹'.number_format($shippingInr).' per order' : 'Free',
                'Study PDFs' => 'Included for buyers',
            ],
            'sample_reviews' => $reviews,
            'rating_avg' => $ratingAvg,
            'rating_count' => $ratingCount,
            'rating_bars' => $ratingBars,
            'total_inr' => $priceInr + $shippingInr,
            'summary' => $summary,
            'sample_pdf_url' => $book->pdf && $book->pdf_access === \App\Support\BookPdf::ACCESS_PUBLIC && ! $book->pdf->isPrivate()
                ? route('pdfs.public', $book->pdf->id) : null,
            'sample_pdf_size' => $book->pdf?->sizeLabel(),
            'buyer_pdf' => $book->pdf && $book->pdf_access === \App\Support\BookPdf::ACCESS_BUYERS,
        ];

        return view('books.show', [
            'title' => $book->title.' — Edition '.$viewBook['edition'].' — Territorial Army exam guide',
            'description' => $book->title.' — Edition '.$viewBook['edition'].'. Visible INR price, delivery, study-access terms and moderated reviews.',
            'canonical' => url()->current(),
            'book' => $viewBook,
            'jsonLd' => self::productJsonLd($book->title, $viewBook['edition'], $priceInr, url()->current())
                + ($ratingCount ? ['aggregateRating' => [
                    '@type' => 'AggregateRating',
                    'ratingValue' => (string) $ratingAvg,
                    'reviewCount' => $ratingCount,
                ]] : []),
        ]);
    }

    private static function productJsonLd(string $title, string $edition, int $priceInr, string $url): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $title,
            'brand' => ['@type' => 'Brand', 'name' => 'Territorial Army exam guide'],
            'description' => 'Edition '.$edition.' of the '.$title.'.',
            'offers' => [
                '@type' => 'Offer',
                'price' => (string) $priceInr,
                'priceCurrency' => 'INR',
                'availability' => 'https://schema.org/InStock',
                'url' => $url,
            ],
        ];
    }
}
