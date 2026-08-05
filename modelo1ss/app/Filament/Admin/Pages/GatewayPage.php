<?php

namespace App\Filament\Admin\Pages;

use App\Models\Gateway;
use App\Models\AproveSaveSetting; // Importação do modelo para verificação de senha
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Hash; // Importação para verificação da senha
use Illuminate\Support\HtmlString;
use Jackiedo\DotenvEditor\Facades\DotenvEditor;

class GatewayPage extends Page
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'filament.pages.gateway-page';

    public ?array $data = [];
    public Gateway $setting;

    /**
     * @dev @anonymous
     * @return bool
     */
    public static function canAccess(): bool
    {
        return auth()->user()->hasRole('admin');
    }

    /**
     * @return void
     */
    public function mount(): void
    {
        $gateway = Gateway::first();
        if (!empty($gateway)) {
            $this->setting = $gateway;
            $this->form->fill($this->setting->toArray());
        } else {
            $this->form->fill();
        }
    }

    /**
     * @param Form $form
     * @return Form
     */
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Abertura e Aprovação de Conta')
                    ->schema([
                        Placeholder::make('akadpay_onboarding_info')
                            ->label('')
                            ->content(new HtmlString('
                                <style>
                                    .akadpay-onboarding {
                                        display: flex;
                                        flex-direction: column;
                                        align-items: center;
                                        gap: 15px;
                                        text-align: center;
                                        padding: 10px 0;
                                    }
                                    .akadpay-onboarding p {
                                        margin: 0 0 10px 0;
                                        font-size: 14px;
                                        line-height: 1.4;
                                    }
                                    .akadpay-onboarding .akadpay-buttons {
                                        display: flex;
                                        flex-wrap: wrap;
                                        justify-content: center;
                                        gap: 15px;
                                        width: 100%;
                                    }
                                    .akadpay-onboarding a {
                                        display: inline-flex;
                                        align-items: center;
                                        justify-content: center;
                                        padding: 12px 18px;
                                        border-radius: 999px;
                                        color: #ffffff;
                                        text-decoration: none;
                                        font-weight: 600;
                                        width: auto;
                                        max-width: 100%;
                                        transition: transform 0.15s ease, box-shadow 0.15s ease;
                                    }
                                    .akadpay-onboarding a:hover {
                                        transform: translateY(-1px);
                                        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
                                    }
                                    .akadpay-onboarding .btn-open {
                                        background: #2563eb;
                                    }
                                    .akadpay-onboarding .btn-manager {
                                        background: #25D366;
                                    }
                                    @media (max-width: 640px) {
                                        .akadpay-onboarding a {
                                            width: 100%;
                                        }
                                    }
                                </style>
                                <div class="akadpay-onboarding">
                                    <p>Abra sua conta clicando no botão abaixo. Após abrir a conta, solicite a aprovação com o gerente.</p>
                                    <div class="akadpay-buttons">
                                        <a class="btn-open" href="https://painel.akadpay.com.br/" target="_blank" rel="noopener noreferrer">Abrir minha conta</a>
                                        <a class="btn-manager" href="https://wa.me/5537998321396?text=Vim%20pela%20DTX.%20Gostaria%20de%20aprovar%20minha%20conta." target="_blank" rel="noopener noreferrer">Falar com o gerente</a>
                                    </div>
                                </div>
                            '))
                            ->columnSpanFull(),
                    ])
                    ->columns(1),

                //   Section::make('Stripe')
                //       ->description('Ajustes de credenciais para a Stripe')
                //      ->schema([
                //          TextInput::make('stripe_public_key')
                //              ->label('Chave Publica')
                //              ->placeholder('Digite a chave publica')
                //              ->maxLength(191)
                //              ->columnSpanFull(),
                //         TextInput::make('stripe_secret_key')
                //             ->label('Chave Privada')
                //             ->placeholder('Digite a chave privada')
                //             ->maxLength(191)
                //              ->columnSpanFull(),
                //          TextInput::make('stripe_webhook_key')
                //             ->label('Chave Webhook')
                //             ->placeholder('Digite a chave do webhook')
                //             ->maxLength(191)
                //              ->columnSpanFull(),
                //      ]),

                // Section::make('DIGITO PAY')
                //->description(new HtmlString('                             
                //  '),)
                //   ->schema([
                //      TextInput::make('digitopay_uri')
                //           ->label('CLIENTE URL')
                //         ->placeholder('Digite a url da api')
                //       ->maxLength(191)
                //     ->columnSpanFull(),
                //     TextInput::make('digitopay_cliente_id')
                //        ->label('CLIENTE ID')
                //         ->placeholder('Digite o client ID')
                //                            ->maxLength(191)
                //                            ->columnSpanFull(),
                //                        TextInput::make('digitopay_cliente_secret')
                //                          ->label('CLIENTE SECRETO')
                //                          ->placeholder('Digite o client secret')
                //                          ->maxLength(191)
                //                          ->columnSpanFull(),
                //                  ]),
                Section::make('BSPAY E PIXUP')
                    ->description(new HtmlString('
                    <b>Seu Webhook:  ' . url("/bspay/callback", [], true) . "</b>"))
                    ->schema([
                        TextInput::make('bspay_uri')
                            ->label('CLIENTE URL')
                            ->placeholder('Digite a url da api')
                            ->maxLength(191)
                            ->columnSpanFull(),
                        TextInput::make('bspay_cliente_id')
                            ->label('CLIENTE ID')
                            ->placeholder('Digite o client ID')
                            ->maxLength(191)
                            ->columnSpanFull(),
                        TextInput::make('bspay_cliente_secret')
                            ->label('CLIENTE SECRETO')
                            ->placeholder('Digite o client secret')
                            ->maxLength(191)
                            ->columnSpanFull(),
                    ])
                    ->visible(false),
                Section::make("AKADPAY")
                    ->description(new HtmlString('
                    <b>Seu Webhook:  ' . url("/akadpay/webhook", [], true) . "</b>"))
                    ->schema([
                        TextInput::make('akadpay_uri')
                            ->label('CLIENTE URL')
                            ->placeholder('Digite a url da api')
                            ->maxLength(191)
                            ->columnSpanFull(),
                        TextInput::make('akadpay_token')
                            ->label('TOKEN')
                            ->placeholder('Digite o token')
                            ->maxLength(191)
                            ->columnSpanFull(),
                        TextInput::make('akadpay_secret')
                            ->label('Secret')
                            ->placeholder('Digite o secret')
                            ->maxLength(191)
                            ->columnSpanFull(),
                    ]),
                //           Section::make('EZZEPAY')
                //                                   ->description(new HtmlString('
                //                          
                //               <b>Seu Webhook:  ' . url("/ezzepay/webhook", [], true) . "</b>"))
                //               ->schema([
                //                   TextInput::make('ezze_uri')
                //                       ->label('CLIENTE URL')
                //                       ->placeholder('Digite a url da api')
                //                       ->maxLength(191)
                //                       ->columnSpanFull(),
                //                   TextInput::make('ezze_client')
                //                       ->label('CLIENTE ID')
                //                       ->placeholder('Digite o client ID')
                //                       ->maxLength(191)
                //                       ->columnSpanFull(),
                //                   TextInput::make('ezze_secret')
                //                        ->label('CLIENTE SECRETO')
                //                       ->placeholder('Digite o client secret')
                //                       ->maxLength(191)
                //                       ->columnSpanFull(),
                //                   TextInput::make('ezze_user')
                //                       ->label('USUARIO DO WEBHOOK')
                //                       ->placeholder('Digite o usuário de autenticação do webhook')
                //                       ->maxLength(191)
                //                        ->columnSpanFull(),
                //                   TextInput::make('ezze_senha')
                //                       ->label('SENHA DO WEBHOOK')
                //                      ->placeholder('Digite a senha de autenticação do webhook')
                //                      ->maxLength(191)
                //                      ->columnSpanFull(),
                //              ]),
                //         Section::make('SUITEPAY (Não Aceita Igame Fácil!)')
                //             ->description(new HtmlString('
                //                         
                //             <b>Para fazer saques libere o IP</b>'))
                //             ->schema([
                //                TextInput::make('suitpay_uri')
                //                    ->label('CLIENTE URL')
                //                     ->placeholder('Digite a url da api')
                //                    ->maxLength(191)
                //                     ->columnSpanFull(),
                //                TextInput::make('suitpay_cliente_id')
                //                    ->label('CLIENTE ID')
                //                    ->placeholder('Digite o client ID')
                //                    ->maxLength(191)
                //                    ->columnSpanFull(),
                //                TextInput::make('suitpay_cliente_secret')
                //                    ->label('CLIENTE SECRETO')
                //                    ->placeholder('Digite o client secret')
                //                    ->maxLength(191)
                //                    ->columnSpanFull(),
                //            ]),

                // Seção para a senha de aprovação
                Section::make('Digite a senha de confirmação')
                    ->description('Obrigatório digitar sua senha de confirmação!')
                    ->schema([
                        TextInput::make('approval_password_save')
                            ->label('Senha de Aprovação')
                            ->password()
                            ->required()
                            ->helperText('Digite a senha para salvar as alterações.')
                            ->maxLength(191),
                    ])->columns(2),
            ])
            ->statePath('data');
    }


    /**
     * @return void
     */
    public function submit(): void
    {
        try {
            if (env('APP_DEMO')) {
                Notification::make()
                    ->title('Atenção')
                    ->body('Você não pode realizar está alteração na versão demo')
                    ->danger()
                    ->send();
                return;
            }

            // Verificação da senha
            $approvalSettings = AproveSaveSetting::first();
            $inputPassword = $this->data['approval_password_save'] ?? '';

            if (!$approvalSettings) {
                Notification::make()
                    ->title('Configuração ausente')
                    ->body('Defina a senha de aprovação antes de salvar alterações.')
                    ->danger()
                    ->send();
                return;
            }

            if (!Hash::check($inputPassword, $approvalSettings->approval_password_save)) {
                Notification::make()
                    ->title('Erro de Autenticação')
                    ->body('Senha incorreta. Por favor, tente novamente.')
                    ->danger()
                    ->send();
                return;
            }

            $setting = Gateway::first();
            if (!empty($setting)) {
                if ($setting->update($this->data)) {
                    if (!empty($this->data['stripe_public_key'])) {
                        $envs = DotenvEditor::load(base_path('.env'));

                        $envs->setKeys([
                            'STRIPE_KEY' => $this->data['stripe_public_key'],
                            'STRIPE_SECRET' => $this->data['stripe_secret_key'],
                            'STRIPE_WEBHOOK_SECRET' => $this->data['stripe_webhook_key'],
                        ]);

                        $envs->save();
                    }

                    Notification::make()
                        ->title('Chaves Alteradas')
                        ->body('Suas chaves foram alteradas com sucesso!')
                        ->success()
                        ->send();
                }
            } else {
                if (Gateway::create($this->data)) {
                    Notification::make()
                        ->title('Chaves Criadas')
                        ->body('Suas chaves foram criadas com sucesso!')
                        ->success()
                        ->send();
                }
            }
        } catch (Halt $exception) {
            Notification::make()
                ->title('Erro ao alterar dados!')
                ->body('Erro ao alterar dados!')
                ->danger()
                ->send();
        }
    }
}
