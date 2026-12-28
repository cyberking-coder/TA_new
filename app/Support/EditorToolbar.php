<?php

namespace App\Support;

use Filament\Forms\Components\RichEditor\TextColor;

/** One toolbar for every text editor in the admin (pages, book, notices). */
class EditorToolbar
{
    public static function buttons(): array
    {
        return [
            ['bold', 'italic', 'underline', 'strike', 'textColor', 'highlight', 'link'],
            ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
            ['h2', 'h3', 'bulletList', 'orderedList', 'blockquote'],
            ['attachFiles', 'undo', 'redo'],
        ];
    }

    /** The website's colours (the same ones as the on-page editor). */
    public static function colors(): array
    {
        return [
            'red'    => TextColor::make('Red', '#c0261b'),
            'green'  => TextColor::make('Army green', '#3f6b1f'),
            'blue'   => TextColor::make('Blue', '#1d4f9c'),
            'orange' => TextColor::make('Orange', '#c85a00'),
            'maroon' => TextColor::make('Maroon', '#7a1f2b'),
            'brass'  => TextColor::make('Brass', '#9a7b22'),
        ];
    }
}
