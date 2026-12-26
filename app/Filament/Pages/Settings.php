<?php

namespace App\Filament\Pages;

use App\Models\AppSetting;
use App\Support\FooterLinks;
use App\Support\NavMenu;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $title = 'Site Settings';
    protected static ?string $navigationLabel = 'Site Settings';
    protected static string|\UnitEnum|null $navigationGroup = 'People & Exams';
    protected static ?int $navigationSort = 99;

    protected string $view = 'filament.pages.settings';

    public function getSubheading(): ?string
    {
        return 'Global on/off switches for the whole site. Turn OTP on to require mobile verification on subscription forms; turn Result Notification off to hide the registration flow when you have no active exam.';
    }

    // Seconds per full loop => label.
    public const NEWSLINE_SPEEDS = [
        '60' => 'Very slow',
        '42' => 'Slow',
        '28' => 'Normal',
        '18' => 'Fast',
        '12' => 'Very fast',
    ];

    public ?array $data = [];

    public function mount(): void
    {
        $navKeys = NavMenu::newKeys();
        $navFill = [];
        foreach (array_values(NavMenu::ITEMS) as $i => $items) {
            $navFill['nav_new_'.$i] = array_values(array_intersect(array_keys($items), $navKeys));
        }

        $this->form->fill($navFill + [
            'otp_enabled'                 => AppSetting::bool('otp_enabled', false),
            'result_notification_enabled' => AppSetting::bool('result_notification_enabled', true),
            'newsline_speed'              => (string) AppSetting::get('newsline_speed', '28'),
            'book_popup_enabled'          => AppSetting::bool('book_popup_enabled', true),
            'label_sender_address'        => (string) AppSetting::get('label_sender_address', ''),
            'book_popup_delay'            => (string) AppSetting::get('book_popup_delay', '1'),
            'book_popup_repeat_hours'     => (string) AppSetting::get('book_popup_repeat_hours', '87600'),
            'footer_columns'              => FooterLinks::columns(),
            'footer_copyright'            => AppSetting::get('footer_copyright', FooterLinks::DEFAULT_COPYRIGHT),
            'footer_note'                 => AppSetting::get('footer_note', FooterLinks::DEFAULT_NOTE),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Verification')
                    ->description('When OTP is ON, every new subscription and result registration must verify a 6-digit code sent to the candidate\'s mobile. Rate-limited; codes expire in 10 minutes.')
                    ->schema([
                        Toggle::make('otp_enabled')
                            ->label('Mobile OTP verification')
                            ->helperText('ON = candidates must verify their mobile with a one-time code. OFF = they can register directly.')
                            ->inline(false),
                    ]),

                Section::make('Menu NEW Badges')
                    ->description('Tick any navbar link or sublink to show the colourful NEW badge next to it. Untick to remove. Pages marked NEW in Pages, and new PDFs on What\'s New, also show it automatically.')
                    ->collapsible()
                    ->schema(collect(array_keys(NavMenu::ITEMS))->map(fn (string $group, int $i) =>
                        CheckboxList::make('nav_new_'.$i)
                            ->label($group)
                            ->options(array_values(NavMenu::ITEMS)[$i])
                            ->columns(2)
                            ->bulkToggleable()
                    )->all()),

                Section::make('Delivery Labels')
                    ->description('Printed at the bottom of every address label from Orders → Print address.')
                    ->schema([
                        Textarea::make('label_sender_address')
                            ->label('Sender (From) address')
                            ->rows(3)
                            ->maxLength(300)
                            ->placeholder("Your name / business\nAddress line\nCity, State — PIN · Mobile"),
                    ]),

                Section::make('Book Popup')
                    ->description('The book popup that appears when the home page opens or is refreshed.')
                    ->schema([
                        Toggle::make('book_popup_enabled')
                            ->label('Show the book popup')
                            ->helperText('OFF = the popup never appears.')
                            ->inline(false)
                            ->live(),
                        Select::make('book_popup_delay')
                            ->label('Appears after')
                            ->options(['0' => 'Immediately', '1' => '1 second', '3' => '3 seconds', '5' => '5 seconds', '10' => '10 seconds', '20' => '20 seconds', '30' => '30 seconds'])
                            ->required()
                            ->native(false)
                            ->visible(fn ($get) => (bool) $get('book_popup_enabled')),
                        Select::make('book_popup_repeat_hours')
                            ->label('How often each visitor sees it')
                            ->options(['87600' => 'Only once', '24' => 'Once a day', '168' => 'Once a week', '720' => 'Once a month', '0' => 'Every visit / refresh'])
                            ->required()
                            ->native(false)
                            ->visible(fn ($get) => (bool) $get('book_popup_enabled')),
                    ])
                    ->columns(3),

                Section::make('Home Page Newsline')
                    ->description('How fast the "Latest" ticker scrolls on the home page. It always pauses when a visitor hovers over it.')
                    ->schema([
                        Select::make('newsline_speed')
                            ->label('Newsline speed')
                            ->options(self::NEWSLINE_SPEEDS)
                            ->required()
                            ->native(false),
                    ]),

                Section::make('Footer Links')
                    ->description('Columns and links shown in the site footer. Use a site path like /pages/privacy, or a full https:// link.')
                    ->collapsible()
                    ->schema([
                        Repeater::make('footer_columns')
                            ->label('Footer columns')
                            ->schema([
                                TextInput::make('heading')->label('Column heading')->maxLength(40)->required(),
                                Repeater::make('links')
                                    ->label('Links')
                                    ->schema([
                                        TextInput::make('label')->label('Link text')->maxLength(60)->required(),
                                        TextInput::make('url')
                                            ->label('Link to')
                                            ->placeholder('/pages/privacy')
                                            ->maxLength(255)
                                            ->required()
                                            ->regex('#^(/(?!/)|https?://|mailto:|tel:)#i')
                                            ->validationMessages(['regex' => 'Start with / for a site page, or https:// for another site.']),
                                    ])
                                    ->columns(2)
                                    ->reorderable()
                                    ->addActionLabel('Add link')
                                    ->defaultItems(1),
                            ])
                            ->itemLabel(fn (array $state) => $state['heading'] ?? null)
                            ->reorderable()
                            ->collapsible()
                            ->maxItems(4)
                            ->addActionLabel('Add column'),
                        TextInput::make('footer_copyright')
                            ->label('Copyright line')
                            ->prefix('Copyright © '.now()->year)
                            ->maxLength(120),
                        TextInput::make('footer_note')
                            ->label('Footer note')
                            ->maxLength(120),
                    ]),

                Section::make('TA Office Written Examination')
                    ->description('Controls whether the public "Register for result notifications" page is reachable at all.')
                    ->schema([
                        Toggle::make('result_notification_enabled')
                            ->label('Result notification registration page')
                            ->helperText('ON = /result/register and its cross-link from SMS Alert pages are visible. OFF = returns 404.')
                            ->inline(false),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save settings')
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();
        AppSetting::set('otp_enabled', (bool) ($data['otp_enabled'] ?? false), auth()->id());
        AppSetting::set('result_notification_enabled', (bool) ($data['result_notification_enabled'] ?? true), auth()->id());
        $navKeys = [];
        foreach (array_values(NavMenu::ITEMS) as $i => $items) {
            $navKeys = array_merge($navKeys, array_intersect((array) ($data['nav_new_'.$i] ?? []), array_keys($items)));
        }
        AppSetting::set('nav_new_keys', json_encode(array_values(array_unique($navKeys))), auth()->id());
        AppSetting::set('label_sender_address', (string) ($data['label_sender_address'] ?? ''), auth()->id());
        AppSetting::set('book_popup_enabled', (bool) ($data['book_popup_enabled'] ?? false), auth()->id());
        if (array_key_exists('book_popup_delay', $data)) {
            AppSetting::set('book_popup_delay', (string) (int) $data['book_popup_delay'], auth()->id());
            AppSetting::set('book_popup_repeat_hours', (string) (int) $data['book_popup_repeat_hours'], auth()->id());
        }
        $speed = (string) ($data['newsline_speed'] ?? '28');
        AppSetting::set('newsline_speed', array_key_exists($speed, self::NEWSLINE_SPEEDS) ? $speed : '28', auth()->id());

        $columns = array_values(array_map(fn ($c) => [
            'heading' => (string) ($c['heading'] ?? ''),
            'links'   => array_values(array_map(fn ($l) => [
                'label' => (string) ($l['label'] ?? ''),
                'url'   => (string) ($l['url'] ?? ''),
            ], $c['links'] ?? [])),
        ], $data['footer_columns'] ?? []));
        AppSetting::set('footer_columns', json_encode($columns, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), auth()->id());
        AppSetting::set('footer_copyright', (string) ($data['footer_copyright'] ?? ''), auth()->id());
        AppSetting::set('footer_note', (string) ($data['footer_note'] ?? ''), auth()->id());

        Notification::make()->title('Settings saved')->success()->send();
    }
}
