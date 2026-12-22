<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms\Components as F;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ManageSettings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|\UnitEnum|null $navigationGroup = 'Storefront';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Settings';

    protected string $view = 'filament.pages.manage-settings';

    public ?array $data = [];

    private const KEYS = [
        'site_name', 'company_logo', 'company_description', 'announcement', 'footer_disclaimer',
        'contact_phone', 'contact_email', 'enquiry_email', 'whatsapp_number', 'store_address',
        'facebook_url', 'instagram_url', 'youtube_url',
        'shipping_fee', 'free_shipping_threshold', 'cod_enabled', 'cod_fee', 'prepaid_discount_percent',
        'care_hours', 'website_address', 'offer_popup', 'meta_pixel_id',
    ];

    public function mount(): void
    {
        $data = [];
        foreach (self::KEYS as $key) {
            $data[$key] = Setting::get($key, Setting::CONTACT_PAGE[$key] ?? null);
        }
        $data['cod_enabled'] = (bool) $data['cod_enabled'];        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Store')->columns(2)->schema([
                F\TextInput::make('site_name')->required(),
                F\FileUpload::make('company_logo')->label('Logo')->image()->disk('uploads')->visibility('public')->maxSize(2048),
                F\Textarea::make('company_description')->columnSpanFull(),
                F\TextInput::make('announcement')->label('Top announcement bar')->columnSpanFull(),
                F\Textarea::make('footer_disclaimer')->columnSpanFull(),
                F\TextInput::make('meta_pixel_id')->label('Meta (Facebook) Pixel ID')->regex('/^\d{5,20}$/')->helperText('Numbers only. Leave empty to switch the pixel off.'),
                F\FileUpload::make('offer_popup')->label('Offer popup image')->image()->disk('uploads')->directory('offers')->visibility('public')->maxSize(2048)
                    ->helperText('Shown every time the home page loads. Remove the image to switch the popup off.'),
            ]),
            Section::make('Contact')->columns(2)->schema([
                F\TextInput::make('contact_phone'),
                F\TextInput::make('contact_email')->email(),
                F\TextInput::make('enquiry_email')->label('Send form enquiries to')->email()->placeholder(Setting::ENQUIRY_EMAIL)->helperText('Contact and consultation forms are e-mailed here (they are also saved under Contact messages).'),
                F\TextInput::make('whatsapp_number')->helperText('With country code, digits only. Used for consultation booking.'),
                F\Textarea::make('store_address')->label('Corporate office address')->rows(4),
                F\TextInput::make('care_hours')->label('Customer care hours'),
                F\TextInput::make('website_address')->label('Website'),
                F\TextInput::make('facebook_url')->url(),
                F\TextInput::make('instagram_url')->url(),
                F\TextInput::make('youtube_url')->url(),
            ]),
            Section::make('Shipping & payment')->columns(2)->schema([
                F\TextInput::make('shipping_fee')->numeric()->minValue(0)->required(),
                F\TextInput::make('free_shipping_threshold')->numeric()->minValue(0)->required()->helperText('0 = never free'),
                F\Toggle::make('cod_enabled')->label('Cash on delivery available'),
                F\TextInput::make('cod_fee')->numeric()->minValue(0)->default(0),
                F\TextInput::make('prepaid_discount_percent')->numeric()->minValue(0)->maxValue(90)->default(0),
            ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        foreach (self::KEYS as $key) {
            $value = $state[$key] ?? null;
            Setting::set($key, is_bool($value) ? ($value ? '1' : '0') : $value);
        }        Notification::make()->title('Settings saved')->success()->send();
    }
}
