<?php

namespace App\Filament\Admin\Pages;

use App\Models\GamesKey;
use App\Models\AproveSaveSetting; // Adicionado para verificação de senha
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;



use App\Models\ConfigPlayFiver;
use Exception;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;




class GamesKeyPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static string $view = 'filament.pages.games-key-page';
    protected static ?string $title = 'Chaves dos Jogos';

    public ?array $data = [];
    public ?GamesKey $setting;

    public static function canAccess(): bool
    {
        return auth()->user()->hasRole('admin');
    }


    /**
     * @return void
     */
    public function mount(): void
    {
        $gamesKey = GamesKey::first();
        $infos = $this->getInfo();
        $formData = [];
        if ($gamesKey) {
            $formData = array_merge($formData, [
                'playfiver_code'   => $gamesKey->playfiver_code,
                'playfiver_token'  => $gamesKey->playfiver_token,
                'playfiver_secret' => $gamesKey->playfiver_secret,
                'royalgames_endpoint' => $gamesKey->royalgames_endpoint,
                'royalgames_secret' => $gamesKey->royalgames_secret,
                'royalgames_code' => $gamesKey->royalgames_code,
                'royalgames_token' => $gamesKey->royalgames_token,
            ]);
        }
        if ($infos) {
            $formData = array_merge($formData, [
                'rtp'           => $infos->rtp,
                'limit_enable'  => $infos->limit_enable,
                'limit_amount'  => $infos->limit_amount,
                'limit_hours'   => $infos->limit_hours,
                'bonus_enable'  => $infos->bonus_enable,
            ]);
        }
        $this->form->fill($formData);
    }

/**
 * @param Form $form
 * @return Form
 */
public function form(Form $form): Form
{
    $data = ConfigPlayFiver::where("edit", true)->latest('id')->first(["edit", "updated_at"]);
    $locked = session()->get('agent_locked', false);
    $minutesPassed = 10;
    if ($data != null) {
        $minutesPassed = now()->diffInMinutes($data->updated_at);
        if ($minutesPassed < 10) {
            $locked = session()->get('agent_locked', true);
        }
    }

    return $form
        ->schema([

                Section::make('Criação de Conta na API de Jogos')
                    ->schema([
                        Placeholder::make('games_api_onboarding')
                            ->label('')
                            ->content(new HtmlString('
                                <style>
                                    .games-api-onboarding {
                                        display: flex;
                                        flex-direction: column;
                                        align-items: center;
                                        text-align: center;
                                        gap: 15px;
                                        padding: 15px 0;
                                    }
                                    .games-api-onboarding p {
                                        margin: 0;
                                        font-size: 14px;
                                        line-height: 1.4;
                                    }
                                    .games-api-onboarding .games-api-buttons {
                                        display: flex;
                                        flex-wrap: wrap;
                                        justify-content: center;
                                        gap: 15px;
                                        width: 100%;
                                    }
                                    .games-api-onboarding a {
                                        display: inline-flex;
                                        align-items: center;
                                        justify-content: center;
                                        padding: 12px 18px;
                                        border-radius: 999px;
                                        background: #7c3aed;
                                        color: #ffffff;
                                        text-decoration: none;
                                        font-weight: 600;
                                        width: auto;
                                        max-width: 100%;
                                        margin: 15px 0;
                                        transition: background-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
                                    }
                                    .games-api-onboarding a:hover {
                                        background: #6d28d9;
                                        transform: translateY(-1px);
                                        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
                                    }
                                    .games-api-onboarding a.secondary {
                                        background: #1e40af;
                                    }
                                    .games-api-onboarding a.secondary:hover {
                                        background: #1e3a8a;
                                    }
                                    @media (max-width: 640px) {
                                        .games-api-onboarding a {
                                            width: 100%;
                                        }
                                    }
                                </style>
                                <div class="games-api-onboarding">
                                    <p>Para utilizar mais de 100 jogos, crie sua conta na API de jogos clicando no botão abaixo.</p>
                                    <div class="games-api-buttons">
                                        <a href="https://painel.dtxapi.site/register" target="_blank" rel="noopener noreferrer">Criar conta na API de jogos</a>
                                        <a class="secondary" href="https://saldo.dtxsistemas.com" target="_blank" rel="noopener noreferrer">Solicitar saldo API</a>
                                    </div>
                                </div>
                            '))
                            ->columnSpanFull(),
                    ])
                    ->columns(1),

                Section::make('API DTX')
                    ->description('Ajustes de credenciais')
                    ->schema([
                        TextInput::make('royalgames_endpoint')
                            ->label('URL')
                            ->placeholder('Digite aqui a URL')
                            ->maxLength(191),
                        TextInput::make('royalgames_secret')
                            ->label('Agent Secret')
                            ->placeholder('Digite aqui o código secreto do agente')
                            ->maxLength(191),
                        TextInput::make('royalgames_code')
                            ->label('Agent Code')
                            ->placeholder('Digite aqui o código do agente')
                            ->maxLength(191),
                        TextInput::make('royalgames_token')
                            ->label('Agent Token')
                            ->placeholder('Digite aqui o token do agente')
                            ->maxLength(191),
                    ])
                    ->columns(3),
            Section::make('CHAVES API')
                ->description(new \Illuminate\Support\HtmlString('
                   
                <b>Sua URL de Callback :  ' . url("/provedora/webhook", [], true) . "</b>"))
                ->schema([
                    Section::make('CHAVES DE ACESSO API')
                        ->description('Você pode obter suas chaves de acesso com o seu agente.')
                        ->schema([
                            TextInput::make('playfiver_code')
                                ->label('CÓDIGO DO AGENTE')
                                ->placeholder('Digite aqui o código do agente')
                                ->maxLength(191),
                            TextInput::make('playfiver_token')
                                ->label('AGENTE TOKEN')
                                ->placeholder('Digite aqui o token do agente')
                                ->maxLength(191),
                            TextInput::make('playfiver_secret')
                                ->label('AGENTE SECRETO')
                                ->placeholder('Digite aqui o código secreto do agente')
                                ->maxLength(191),
                        ])->columns(3),
                    Section::make('CONFIGURAÇÃO DO AGENTE')
                        ->description('Você pode configurar o RTP, os limites e os bônus nesta área')
                        ->schema([
                            TextInput::make('rtp')
                                ->label('RTP')
                                ->disabled(fn () => $locked),
                            TextInput::make('limit_amount')
                                ->label('Quantia de limite')
                                ->disabled(fn () => $locked),
                            TextInput::make('limit_hours')
                                ->label('Quantas horas vale o limite')
                                ->disabled(fn () => $locked),
                            Toggle::make('limit_enable')
                                ->label('Limite ativo')
                                ->disabled(fn () => $locked),
                            Toggle::make('bonus_enable')
                                ->label('Bônus ativo')
                                ->disabled(fn () => $locked),
                            Placeholder::make('')
                                ->extraAttributes(['class' => 'flex justify-end'])
                                ->disabled(fn () => $locked)
                                ->content(fn () => new \Illuminate\Support\HtmlString('
                                    <button 
                                        type="button"
                                        wire:click="saveInfo"
                                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
                                        style="background-color: #f800ff; border-radius: 17px; width: 164px;text-align: center; cursor:pointer;">
                                        Atualizar Informações
                                    </button>
                                ')),
                            View::make('filament.forms.locked-agent')
                                ->viewData(["minutes" => 10 - $minutesPassed])
                                ->visible(fn() => $locked),
                        ])->columns(3)
                        ->extraAttributes(['class' => 'relative overflow-hidden min-h-[250px] bg-white/30 backdrop-blur-lg']),
                ]),
            // Nova seção para solicitar a senha de 2FA antes de salvar alterações
            Section::make('Digite a senha de confirmação')
            ->description('Obrigatório digitar sua senha de confirmação!')
            ->schema([
                TextInput::make('approval_password_save')
                    ->label('Senha de Aprovação')
                    ->password()
                    ->required()
                    ->helperText('Digite a senha para salvar as alterações.')
                    ->maxLength(191),
            ])->columns(3),
        ])
        ->statePath('data');
}


public function saveInfo() {
    try{
        $setting = GamesKey::first();

        $response = Http::withOptions([
            'force_ip_resolve' => 'v4', // Forçar IPv4
        ])->put('https://api.playfivers.com/api/v2/agent', [
            'agentToken' => $setting->playfiver_token,
            'secretKey'  => $setting->playfiver_secret,
            "rtp" => $this->data['rtp'],
            "limit_enable" => $this->data['limit_enable'],
            "limite_amount" => $this->data['limit_amount'],
            "limit_hours" => $this->data['limit_hours'],
            "bonus_enable" => $this->data['bonus_enable']
        ]);

        if($response->successful()){
            ConfigPlayFiver::latest('id')->update(["edit" => true]);
            // Redirecionamento removido
        }

        Notification::make()
            ->title('Atenção')
            ->body('Ocorreu um erro ao tentar atualizar os dados da playfiver')
            ->danger()
            ->send();
    }catch(Exception $e){
        Notification::make()
            ->title('Atenção')
            ->body('Ocorreu um erro ao tentar atualizar os dados da playfiver')
            ->danger()
            ->send();
    }
}

    private function getInfo()
    {
        try{
            $setting = GamesKey::first();
            $response = Http::withOptions([
                'force_ip_resolve' => 'v4', // Forçar IPv4
            ])->get('https://api.playfivers.com/api/v2/agent', [
                'agentToken' => $setting->playfiver_token,
                'secretKey'  => $setting->playfiver_secret,
            ]);
    
            if ($response->successful()) {
                $response = $response->json();
                $data = ConfigPlayFiver::create([
                    'rtp' => $response['data']['rtp'],
                    'limit_enable' => $response['data']['limit_enable'],
                    'limit_amount' => $response['data']['limit_amount'],
                    'limit_hours' => $response['data']['limit_hours'],
                    'bonus_enable' => $response['data']['bonus_enable'],
                ]);
                return $data; 
            } else {
                $data = ConfigPlayFiver::latest('id')->first();
                if($data == null){
                    throw new Exception();
                }
                return $data; 
            }
        } catch(Exception $e) {
            Log::error('Erro ao atualizar informações da PlayFiver:', ['exception' => $e->getMessage()]);
            Notification::make()
                ->title('Atenção')
                ->body('Ocorreu um erro ao tentar recuperar os dados da playfiver')
                ->danger()
                ->send();
            return null;
        }
    }
    
    /**
     * @return void
     */
    public function submit(): void
    {
        try {
            // Se a aplicação estiver em modo demo, bloqueia a alteração.
            if (env('APP_DEMO')) {
                Notification::make()
                    ->title('Atenção')
                    ->body('Você não pode realizar esta alteração na versão demo')
                    ->danger()
                    ->send();
                return;
            }
    
            // Verificação da senha
            $approvalSettings = AproveSaveSetting::first();
            $inputPassword = $this->data['approval_password_save'] ?? '';

            if (!Hash::check($inputPassword, $approvalSettings->approval_password_save)) {
                Notification::make()
                    ->title('Erro de Autenticação')
                    ->body('Senha incorreta. Por favor, tente novamente.')
                    ->danger()
                    ->send();
                return;
            }   
            
            // Preparar dados para salvar (incluindo campos da Royal Games)
            $dataToSave = [
                'playfiver_code' => $this->data['playfiver_code'] ?? null,
                'playfiver_token' => $this->data['playfiver_token'] ?? null,
                'playfiver_secret' => $this->data['playfiver_secret'] ?? null,
                'royalgames_endpoint' => $this->data['royalgames_endpoint'] ?? null,
                'royalgames_secret' => $this->data['royalgames_secret'] ?? null,
                'royalgames_code' => $this->data['royalgames_code'] ?? null,
                'royalgames_token' => $this->data['royalgames_token'] ?? null,
            ];
            
            // Prossegue com a atualização ou criação dos dados
            $setting = GamesKey::first();
            if (!empty($setting)) {
                if ($setting->update($dataToSave)) {
                    Notification::make()
                        ->title('Sucesso!')
                        ->body('Suas credenciais foram alteradas com sucesso!')
                        ->success()
                        ->send();
                }
            } else {
                if (GamesKey::create($dataToSave)) {
                    Notification::make()
                        ->title('Sucesso!')
                        ->body('Suas credenciais foram criadas com sucesso!')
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
