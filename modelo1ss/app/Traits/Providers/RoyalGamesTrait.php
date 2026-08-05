<?php

namespace App\Traits\Providers;

use App\Helpers\Core as Helper;
use App\Models\Game;
use App\Models\GamesKey;
use App\Models\GGRGames;
use App\Models\Order;
use App\Models\Provider;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Traits\Missions\MissionTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

trait RoyalGamesTrait
{
    use MissionTrait;

    /**
     * 456
     * @dev thigasdev -> https://t.me/thigasdev
     * @var string
     */
    protected static $agentCode;
    protected static $agentToken;
    protected static $agentSecretKey;
    protected static $apiEndpoint;

    /**
     * @dev thigasdev -> https://t.me/thigasdev
     * @return void
     */
    public static function getCredentialsRoyalGames(): bool
    {
        $setting = GamesKey::first();
        if (!$setting) {
            throw new \Exception("GamesKey credentials not found");
        }

        self::$agentCode = $setting->getAttributes()['royalgames_code'];
        self::$agentToken = $setting->getAttributes()['royalgames_token'];
        self::$agentSecretKey = $setting->getAttributes()['royalgames_secret'];
        self::$apiEndpoint = $setting->getAttributes()['royalgames_endpoint'];

        return true;
    }
    public static function GenerateTokenRoyalGames()
    {
        Log::info('TokenGeneration: Start process');

        try {
            if (self::getCredentialsRoyalGames()) {
                $tokengenerate = base64_encode(self::$agentToken . ':' . self::$agentSecretKey);
                Log::info('TokenGeneration: Credentials encoded', ['token_base64' => $tokengenerate]);

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $tokengenerate,
                ])->post(self::$apiEndpoint . '/api/auth/authentication');

                if ($response->successful()) {
                    $data = $response->json();
                    if (!empty($data['access_token'])) {
                        Log::info('TokenGeneration: Token generated successfully', ['token' => $data['access_token']]);
                        return $data['access_token'];
                    } else {
                        Log::error('TokenGeneration: API response missing access_token', ['response' => $data]);
                    }
                } else {
                    Log::error('TokenGeneration: Failed HTTP request', [
                        'status' => $response->status(),
                        'response' => $response->body()
                    ]);
                }
            } else {
                Log::error('TokenGeneration: Failed to retrieve API credentials');
            }
        } catch (\Exception $e) {
            Log::error('TokenGeneration: Exception occurred', ['message' => $e->getMessage()]);
        }

        Log::error('TokenGeneration: Token generation failed');
        return null;
    }

    public static function LoadingGamesRoyalGames()
    {
        if (self::getCredentialsRoyalGames()) {
            $postArray = [
                "agent_code" => "",
                "agent_token" => "",
                "user_code" => "test",
                "game_type" => "slot",
                "provider_code" => "PRAGMATIC",
                "game_code" => "vs20doghouse",
                "lang" => "en",
                "user_balance" => 1000
            ];

            $response = Http::post(self::$apiEndpoint . 'game_launch', $postArray);

            if ($response->successful()) {
                $games = $response->json();

                dd($games);
            }
        }
    }

    public static function UpdateRTPRoyalGames($rtp, $provider)
    {
        if (self::getCredentialsRoyalGames()) {
            $postArray = [
                "method" => "control_rtp",
                "agent_code" => self::$agentCode,
                "agent_token" => self::$agentToken,
                "provider_code" => $provider,
                "user_code" => auth('api')->id() . '',
                "rtp" => $rtp
            ];

            $response = Http::post(self::$apiEndpoint, $postArray);

            if ($response->successful()) {
            }
        }
    }


    public static function createUserRoyalGames()
    {
        if (self::getCredentialsRoyalGames()) {
            $postArray = [
                "method" => "user_create",
                "agent_code" => self::$agentCode,
                "agent_token" => self::$agentToken,
                "user_code" => auth('api')->id() . '',
            ];

            $response = Http::post(self::$apiEndpoint, $postArray);

            if ($response->successful()) {
                return true;
            }
            return false;
        }
        return false;
    }


    public static function GameLaunchRoyalGames($provider_code, $game_code, $lang, $userId)
    {
        Log::info('GameLaunch: Start process', [
            'provider_code' => $provider_code,
            'game_code' => $game_code,
            'lang' => $lang,
            'userId' => $userId
        ]);
        if ($token = self::GenerateTokenRoyalGames()) {
            $wallet = Wallet::where('user_id', $userId)->first();
            if (!$wallet) {
                return response()->json(['status' => 0, 'msg' => 'USER_WALLET_NOT_FOUND']);
            }
            Log::info('GameLaunch: User wallet retrieved', [
                'user_balance' => $wallet->total_balance,
                'userId' => $userId
            ]);
            $postArray = [
                "agent_code" => self::$agentCode,
                "agent_token" => self::$agentToken,
                "user_code" => $userId . '',
                "provider_code" => $provider_code,
                "game_code" => $game_code,
                "currency" => "BRL",
                'user_balance' => $wallet->total_balance,
                "lang" => $lang
            ];
            Log::info('GameLaunch: Sending API request to game launch', ['postArray' => $postArray]);


            //\DB::table('debug')->insert(['text' => json_encode($postArray)]);
            $response = Http::withToken($token)->get(self::$apiEndpoint . '/api/games/game_launch', $postArray);
            if ($response->successful()) {

                $data = $response->json();
                Log::info('GameLaunch: API response successful', ['response' => $data]);

                $data['launchUrl'] = $data['gameUrl'];

                Log::info('GameLaunch: Game launch successful', ['launchUrl' => $data['launchUrl']]);
                return $data;
            } else {
                Log::error('GameLaunch: API request failed', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);
                return false;
            }
        }
    }



    public static function getRoyalGamesBalance()
    {
        try {
            if (self::getCredentialsRoyalGames()) {
                $dataArray = [
                    "agent_code" => self::$agentCode,
                    "agent_token" => self::$agentToken,
                ];

                $response = Http::post(self::$apiEndpoint . '/info', $dataArray);

                if ($response->successful()) {
                    $data = $response->json();

                    return $data['agent_balance'] ?? 0;
                } else {
                    return 0;
                }
            }
        } catch (\Exception $e) {
            return 0;
        }
    }


    private static function PrepareTransactionsRoyalGames($walletId, $userCode, $txnId, $betMoney, $winMoney, $gameCode, $providerCode)
    {
        $wallet = Wallet::find($walletId);
        if (!$wallet) {
            return response()->json(['status' => 0, 'msg' => 'WALLET_NOT_FOUND']);
        }
        $user = User::find($wallet->user_id);

        $typeAction = 'bet';
        $bet = floatval($betMoney);

        // Verifica se há saldo suficiente e desconta a aposta
        $changeBonus = Helper::DiscountBalance($wallet, $bet);
        if ($changeBonus != 'no_balance') {
            // Cria uma transação de aposta
            $transaction = self::CreateTransactionsRoyalGames($userCode, time(), $txnId, $typeAction, $changeBonus, $bet, $gameCode, $gameCode);
            if ($transaction) {

                // Salvar transação GGR
                GGRGames::create([
                    'user_id' => $userCode,
                    'provider' => $providerCode,
                    'game' => $gameCode,
                    'balance_bet' => $bet,
                    'balance_win' => $winMoney,
                    'currency' => $wallet->currency,
                    'aggregator' => "wordslot",
                    'type' => $winMoney > 0 ? "win" : "loss"
                ]);

                return $transaction;
            }
        } else {
            return response()->json([
                'status' => 0,
                'msg' => "INVALID_USER"
            ]);
        }
        return false;
    }



    public static function WebhooksRoyalGames($request)
    {
        switch ($request->method) {
            case "user_balance":
                return self::GetUserBalanceRoyalGames($request);
            case "game_callback":
                return self::GameCallbackRoyalGames($request);
            case "money_callback":
                return self::MoneyCallbackRoyalGames($request);
            default:
                return response()->json(['status' => 0]);
        }
    }


    public static function GetUserBalanceRoyalGames($request)
    {
        $wallet = Wallet::where('user_id', $request->user_code)->where('active', 1)->first();
        if (!empty($wallet) && $wallet->total_balance > 0) {
            return response()->json([
                'status' => 1,
                'user_balance' => $wallet->total_balance
            ]);
        }

        return response()->json([
            'status' => 0,
            'msg' => "INVALID_USER"
        ]);
    }


    public static function GameCallbackRoyalGames($request)
    {
        $data = $request->all();
        try {
            if ($data['game_type'] == 'slot' && isset($data['slot'])) {
                return self::ProcessPlayRoyalGames($data, $request->user_code, 'slot');
            }

            if ($data['game_type'] == 'live' && isset($data['live'])) {
                return self::ProcessPlayRoyalGames($data, $request->user_code, 'live');
            }

            return response()->json([
                'status' => 0,
                'msg' => 'INVALID_USER	'
            ]);
        } catch (\Exception $e) {
            \Log::error('GameCallback Error: ' . $e->getMessage());
            return response()->json(['status' => 0, 'msg' => 'SERVER_ERROR']);
        }
    }


    private static function ProcessPlayRoyalGames($data, $userId, $type)
    {
        $wallet = Wallet::where('user_id', $userId)->where('active', 1)->first();
        if (!empty($wallet)) {
            $game = Game::where('game_code', $data[$type]['game_code'])->first();
            self::CheckMissionExist($userId, $game);

            /// verificar se é transação de vitoria duplicada
            $transactionWin = Order::where('transaction_id', $data[$type]['txn_id'])->where('type', 'win')->first();
            if (!empty($transactionWin)) {
                return response()->json([
                    'status' => 0,
                    'user_balance' => $wallet->total_balance,
                    'msg' => 'DUPLICATED_REQUEST'
                ]);
            }

            $transaction = Order::where('transaction_id', $data[$type]['txn_id'])->where('type', 'bet')->first();
            if (!empty($transaction)) {
                if (floatval($data[$type]['win']) > 0) {

                    GGRGames::create([
                        'user_id' => $wallet->user_id,
                        'provider' => $data[$type]['provider_code'],
                        'game' => $data[$type]['game_code'],
                        'balance_bet' => $data[$type]['bet'],
                        'balance_win' => $data[$type]['win'],
                        'currency' => $wallet->currency,
                        'aggregator' => "wordslot",
                        "type" => "win"
                    ]);

                    Helper::generateGameHistory(
                        $wallet->user_id,
                        'win',
                        $data[$type]['win'],
                        $transaction->amount,
                        $transaction->getAttributes()['type_money'],
                        $transaction->transaction_id
                    );

                    $wallet = Wallet::where('user_id', $userId)->where('active', 1)->first();
                    return response()->json([
                        'status' => 1,
                        'user_balance' => $wallet->total_balance,
                    ]);
                } else {
                    return response()->json([
                        'status' => 0,
                        'user_balance' => $wallet->total_balance,
                        'msg' => 'DUPLICATED_REQUEST'
                    ]);
                }
            }


            /// verificar se tem saldo
            if (floatval($wallet->total_balance) >= $data[$type]['bet']) {

                /// verificar se usuário tem desafio ativo
                self::CheckMissionExist($userId, $game);
                $transaction = self::PrepareTransactionsRoyalGames(
                    $wallet->id,
                    $userId,
                    $data[$type]['txn_id'],
                    $data[$type]['bet'],
                    $data[$type]['win'],
                    $data[$type]['game_code'],
                    $data[$type]['provider_code']
                );

                if ($transaction) {
                    /// verificar se é transação de vitoria duplicada
                    $transactionWin2 = Order::where('transaction_id', $data[$type]['txn_id'])->where('type', 'win')->first();
                    if (!empty($transactionWin2)) {
                        $wallet = Wallet::where('user_id', $userId)->where('active', 1)->first();
                        return response()->json([
                            'status' => 0,
                            'user_balance' => $wallet->total_balance,
                            'msg' => 'DUPLICATED_REQUEST'
                        ]);
                    }

                    $transaction = Order::where('transaction_id', $data[$type]['txn_id'])->where('type', 'bet')->first();
                    if (!empty($transaction)) {
                        if (floatval($data[$type]['win']) > 0) {
                            GGRGames::create([
                                'user_id' => $wallet->user_id,
                                'provider' => $data[$type]['provider_code'],
                                'game' => $data[$type]['game_code'],
                                'balance_bet' => $data[$type]['bet'],
                                'balance_win' => $data[$type]['win'],
                                'currency' => $wallet->currency,
                                'aggregator' => "wordslot",
                                "type" => "loss"
                            ]);

                            Helper::generateGameHistory(
                                $wallet->user_id,
                                'win',
                                $data[$type]['win'],
                                $transaction->amount,
                                $transaction->getAttributes()['type_money'],
                                $transaction->transaction_id
                            );

                            $wallet = Wallet::where('user_id', $userId)->where('active', 1)->first();
                            return response()->json([
                                'status' => 1,
                                'user_balance' => $wallet->total_balance,
                            ]);
                        }
                    }

                    Helper::generateGameHistory(
                        $wallet->user_id,
                        'bet',
                        $data[$type]['win'],
                        $transaction->amount,
                        $transaction->getAttributes()['type_money'],
                        $transaction->transaction_id
                    );


                    $wallet = Wallet::where('user_id', $userId)->where('active', 1)->first();
                    return response()->json([
                        'status' => 1,
                        'user_balance' => $wallet->total_balance,
                    ]);
                } else {
                    return response()->json([
                        'status' => 0,
                        'msg' => 'INSUFFICIENT_USER_FUNDS'
                    ]);
                }
            }
        }
    }

    public static function MoneyCallbackRoyalGames($request)
    {
        $data = $request->all();

        $transaction = Order::where('transaction_id', $data['txn_id'])->first();
        $wallet = Wallet::where('user_id', $transaction->user_id)->first();

        if (!empty($transaction) && !empty($wallet)) {
        }

        return response()->json([
            'status' => 1,
            'user_balance' => $wallet->total_balance
        ]);
    }

    private static function CreateTransactionsRoyalGames($playerId, $betReferenceNum, $transactionID, $type, $changeBonus, $amount, $game, $pn)
    {

        $order = Order::create([
            'user_id' => $playerId,
            'session_id' => $betReferenceNum,
            'transaction_id' => $transactionID,
            'type' => $type,
            'type_money' => $changeBonus,
            'amount' => $amount,
            'providers' => 'RoyalGames',
            'game' => $game,
            'game_uuid' => $pn,
            'round_id' => 1,
        ]);

        if ($order) {
            return $order;
        }

        return false;
    }


    public static function getProviderRoyalGames($param)
    {
        if (self::getCredentialsRoyalGames()) {
            $response = Http::post(self::$apiEndpoint . 'provider_list', [
                'agent_code' => self::$agentCode,
                'agent_token' => self::$agentToken,
                'game_type' => $param, ///  [slot, casino, pachinko]
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if ($data['status'] == 1) {
                    foreach ($data['providers'] as $provider) {
                        $checkProvider = Provider::where('code', $provider['code'])->where('distribution', 'RoyalGames')->first();
                        if (empty($checkProvider)) {

                            $dataProvider = [
                                'code' => $provider['code'],
                                'name' => $provider['name'],
                                'rtp' => 90,
                                'status' => 1,
                                'distribution' => 'RoyalGames',
                            ];

                            Provider::create($dataProvider);
                        }
                    }
                }
            }
        }
    }


    public static function getGamesRoyalGames()
    {
        if (self::getCredentialsRoyalGames()) {
            $providers = Provider::where('distribution', 'RoyalGames')->get();
            foreach ($providers as $provider) {
                $response = Http::post(self::$apiEndpoint . '/game_list', [
                    'agent_code' => self::$agentCode,
                    'agent_token' => self::$agentToken,
                    'provider_code' => $provider->code
                ]);

                if ($response->successful()) {
                    $data = $response->json();

                    if (isset($data['games'])) {
                        foreach ($data['games'] as $game) {
                            $checkGame = Game::where('provider_id', $provider->id)->where('game_code', $game['game_code'])->first();
                            if (empty($checkGame)) {
                                if (!empty($game['banner'])) {
                                    $image = self::uploadFromUrlRoyalGames($game['banner'], $game['game_code']);
                                } else {
                                    $image = null;
                                }

                                if (!empty($game['game_code']) && !empty($game['game_name'])) {
                                    $data = [
                                        'provider_id' => $provider->id,
                                        'game_id' => $game['game_code'],
                                        'game_code' => $game['game_code'],
                                        'game_name' => $game['game_name'],
                                        'technology' => 'html5',
                                        'distribution' => 'RoyalGames',
                                        'rtp' => 90,
                                        'cover' => $image,
                                        'status' => 1,
                                    ];

                                    Game::create($data);
                                }
                            }
                        }
                    }
                }
            }
        }
    }


    private static function uploadFromUrlRoyalGames($url, $name = null)
    {
        try {
            $client = new \GuzzleHttp\Client();
            $response = $client->get($url);

            if ($response->getStatusCode() === 200) {
                $fileContent = $response->getBody();

                // Extrai o nome do arquivo e a extensão da URL
                $parsedUrl = parse_url($url);
                $pathInfo = pathinfo($parsedUrl['path']);
                //$fileName = $pathInfo['filename'] ?? 'file_' . time(); // Nome do arquivo
                $fileName = $name ?? $pathInfo['filename'];
                $extension = $pathInfo['extension'] ?? 'png';

                // Monta o nome do arquivo com o prefixo e a extensão
                $fileName = 'fivers/' . $fileName . '.' . $extension;

                // Salva o arquivo usando o nome extraído da URL
                Storage::disk('public')->put($fileName, $fileContent);

                return $fileName;
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
