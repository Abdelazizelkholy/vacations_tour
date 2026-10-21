<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\PaymentOptions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Which payment methods customers can choose when booking, and the
 * InstaPay / bank account details shown to them for manual transfers.
 */
class PaymentSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Payment Settings';

    protected static ?string $title = 'Payment Settings';

    protected static ?int $navigationSort = 90;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(collect(PaymentOptions::SETTINGS)
            ->mapWithKeys(fn ($default, $key) => [$key => PaymentOptions::setting($key)])
            ->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Online Payment (Paymob)')
                    ->description(PaymentOptions::paymobConfigured()
                        ? 'Paymob keys are set in .env.'
                        : 'Paymob keys are NOT set in .env (PAYMOB_SECRET_KEY, PAYMOB_PUBLIC_KEY, PAYMOB_INTEGRATION_ID_CARD / _WALLET) — online payment stays hidden until they are.')
                    ->schema([
                        Toggle::make('payment_online_enabled')
                            ->label('Offer online payment (card / wallet)'),
                    ]),

                Section::make('InstaPay')
                    ->schema([
                        Toggle::make('payment_instapay_enabled')
                            ->label('Offer InstaPay')
                            ->live()
                            ->columnSpanFull(),

                        TextInput::make('instapay_address')
                            ->label('InstaPay Address')
                            ->placeholder('e.g. vacationstours@instapay')
                            ->required(fn (Get $get) => $get('payment_instapay_enabled') && blank($get('instapay_phone'))),

                        TextInput::make('instapay_phone')
                            ->label('Mobile Number linked to InstaPay')
                            ->tel(),

                        TextInput::make('instapay_account_name')
                            ->label('Account Holder Name'),

                        TextInput::make('instapay_link')
                            ->label('InstaPay Payment Link')
                            ->url()
                            ->placeholder('https://ipn.eg/S/...')
                            ->helperText('Optional — shown as a "Pay with InstaPay" button.'),
                    ])
                    ->columns(2),

                Section::make('Bank Transfer')
                    ->schema([
                        Toggle::make('payment_bank_enabled')
                            ->label('Offer bank transfer')
                            ->live()
                            ->columnSpanFull(),

                        TextInput::make('bank_name')
                            ->label('Bank Name')
                            ->required(fn (Get $get) => (bool) $get('payment_bank_enabled')),

                        TextInput::make('bank_account_name')
                            ->label('Account Holder Name')
                            ->required(fn (Get $get) => (bool) $get('payment_bank_enabled')),

                        TextInput::make('bank_account_number')
                            ->label('Account Number')
                            ->required(fn (Get $get) => $get('payment_bank_enabled') && blank($get('bank_iban'))),

                        TextInput::make('bank_iban')
                            ->label('IBAN'),

                        TextInput::make('bank_branch')
                            ->label('Branch'),
                    ])
                    ->columns(2),

                Section::make('Note shown with transfer details')
                    ->schema([
                        Textarea::make('transfer_note_ar')
                            ->label('Note (Arabic)')
                            ->placeholder('مثال: برجاء كتابة رقم الحجز في ملاحظات التحويل، والحجز بيتأكد بعد مراجعة التحويل خلال 24 ساعة.'),

                        Textarea::make('transfer_note_en')
                            ->label('Note (English)'),
                    ])
                    ->columns(2),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save')
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        Setting::setMany($this->form->getState());

        Notification::make()
            ->title('Payment settings saved')
            ->success()
            ->send();
    }
}
