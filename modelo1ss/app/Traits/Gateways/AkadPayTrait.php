<?php

namespace App\Traits\Gateways;

use App\Helpers\Core;
use App\Models\AffiliateHistory;
use App\Models\AffiliateLogs;
use App\Models\AffiliateWithdraw;
use App\Models\Deposit;
use App\Models\Gateway;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Helpers\Core as Helper;
use App\Notifications\NewDepositNotification;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

trait AkadPayTrait
{
    protected static string $uriAkadPay = 'https://painel.akadpay.com.br/api/';
    protected static string $tokenAkadPay = '';
    protected static string $secretAkadPay = '';

    private static function generateCredentialsAkadpay()
    {
        $setting = Gateway::first();
        if (!empty($setting)) {
            self::$uriAkadPay = $setting->getAttributes()['akadpay_uri'] ?: self::$uriAkadPay;
            self::$tokenAkadPay = $setting->getAttributes()['akadpay_token'] ?: self::$tokenAkadPay;
            self::$secretAkadPay = $setting->getAttributes()['akadpay_secret'] ?: self::$secretAkadPay;
        }
    }

    /**
     * Gera um número de telefone brasileiro aleatório
     */
    private static function generateRandomBrazilianPhone(): string
    {
        $ddds = [
            '11',
            '12',
            '13',
            '14',
            '15',
            '16',
            '17',
            '18',
            '19',
            '21',
            '22',
            '24',
            '27',
            '28',
            '31',
            '32',
            '33',
            '34',
            '35',
            '37',
            '38',
            '41',
            '42',
            '43',
            '44',
            '45',
            '46',
            '47',
            '48',
            '49',
            '51',
            '53',
            '54',
            '55',
            '61',
            '62',
            '63',
            '64',
            '65',
            '66',
            '67',
            '68',
            '69',
            '71',
            '73',
            '74',
            '75',
            '77',
            '79',
            '81',
            '82',
            '83',
            '84',
            '85',
            '86',
            '87',
            '88',
            '89',
            '91',
            '92',
            '93',
            '94',
            '95',
            '96',
            '97',
            '98',
            '99'
        ];

        $ddd = $ddds[array_rand($ddds)];

        $prefix = '9';
        $firstPart = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        $secondPart = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);

        return "$ddd$prefix$firstPart$secondPart";
    }

    public function requestQrcodeAkadpay($request)
    {
        try {
            $setting = Core::getSetting();
            $rules = [
                'amount' => ['required', 'numeric', 'min:' . $setting->min_deposit, 'max:' . $setting->max_deposit],
                'cpf'    => ['required', 'string', 'max:255'],
            ];

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json($validator->errors(), 400);
            }
            self::generateCredentialsAkadpay();
            $idUnico = uniqid();

            // Lista de documentos CPF
            $documents = [
                '14636356721',
                '02087283176',
                '05794814683',
                '05597796585',
                '05514217116',
                '49401804842',
                '04864815143',
                '12655002903',
                '03668359393',
                '49401804842',
                '05206565636',
                '09292464973',
                '05514217116',
                '97530360868',
                '01602177171',
                '01779929056',
                '02171106905',
                '02988312877',
                '03354961139',
                '06119316809',
                '11270730878',
                '06293193911',
                '33562011822',
                '70315776161',
                '05514217116',
                '03164385889',
                '86156951563',
                '86372376571',
                '86526525547',
                '00142422223',
                '01851538607',
                '03526866180',
                '04081492484',
                '05061044002',
                '07652334527',
                '07693233679',
                '08028178588',
                '08284076578',
                '11632489830',
                '08281096993',
                '29157456844',
                '06686148547'
            ];

            $randomDocument = $documents[array_rand($documents)];

            $randomPhone = self::generateRandomBrazilianPhone();

            $response = Http::withOptions([
                'curl' => [
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                ]
            ])->post(self::$uriAkadPay . 'wallet/deposit/payment', [
                "token" => self::$tokenAkadPay,
                "secret" => self::$secretAkadPay,
                "postback" => url('/akadpay/callback', [], true),
                "amount" => (float) $request->input("amount"),
                "debtor_name" => auth('api')->user()->name,
                "email" => auth('api')->user()->email,
                "debtor_document_number" => $randomDocument,
                "phone" => $randomPhone,
                "method_pay" => "pix",
            ]);

            Log::info($response);
            if ($response->successful()) {
                $responseData = $response->json();
                $token = self::generateTransactionBsPay(
                    $responseData['idTransaction'],
                    $request->input("amount"),
                    $idUnico,
                    $request->input('accept_bonus') ?? false
                );
                self::generateDepositBsPay($responseData['idTransaction'], $request->input("amount"));
                return response()->json(['status' => true, 'idTransaction' => $responseData['idTransaction'], 'qrcode' => $responseData['qrcode'], 'token' => $token]);
            }
            return response()->json(['error' => "Ocorreu uma falha ao entrar em contato com o banco."], 500);
        } catch (Exception $e) {
            Log::info($e);
            return response()->json(['error' => 'Erro interno'], 500);
        }
    }

    private static function pixCashOutAkadpay($id, $tipo)
    {
        $withdrawal = Withdrawal::find($id);
        if ($tipo == "afiliado") {
            $withdrawal = AffiliateWithdraw::find($id);
        }

        if ($withdrawal != null) {
            $pixKeyTypeMap = [
                'document' => 'cpf',
                'phoneNumber' => 'telefone',
                'email' => 'email',
                'randomKey' => 'aleatoria'
            ];

            $pixKeyType = $pixKeyTypeMap[$withdrawal->pix_type] ?? 'aleatoria';

            if ($withdrawal->pix_type == 'document') {
                $pixKey = Helper::soNumero($withdrawal->pix_key);
                $pixKeyType = (strlen($pixKey) == 11) ? 'cpf' : 'cnpj';
            } else {
                $pixKey = $withdrawal->pix_key;
            }

            if ($withdrawal->pix_type == 'phoneNumber') {
                $pixKey = '+55' . Helper::soNumero($pixKey);
            }

            $user = $withdrawal->user;
            $recipientName = trim($withdrawal->name ?? trim(($user->name ?? '') . ' ' . ($user->last_name ?? '')));
            $recipientDocument = Helper::soNumero($withdrawal->cpf ?? $user->cpf ?? '');

            if (empty($recipientName) || empty($recipientDocument)) {
                Log::error('Dados do jogador incompletos para saque AkadPay', [
                    'withdrawal_id' => $withdrawal->id,
                    'tipo' => $tipo,
                    'has_name' => !empty($recipientName),
                    'has_document' => !empty($recipientDocument),
                ]);
                return false;
            }

            $recipientDocumentType = strlen($recipientDocument) > 11 ? 'cnpj' : 'cpf';

            $callbackUrl = url('/akadpay/webhook');
            self::generateCredentialsAkadpay();
            $pixoutUrl = rtrim(self::$uriAkadPay ?: 'https://painel.akadpay.com.br/api/', '/') . '/pixout';
            $idempotencyKey = substr(sprintf('withdraw-%s-%s', $tipo ?: 'user', $withdrawal->id), 0, 100);

            $response = Http::withHeaders([
                "Content-Type" => "application/json",
                "Accept" => "application/json"
            ])->post($pixoutUrl, [
                "token" => self::$tokenAkadPay,
                "secret" => self::$secretAkadPay,
                "amount" => $withdrawal->amount,
                "pixKey" => $pixKey,
                "pixKeyType" => $pixKeyType,
                "recipient" => [
                    "name" => $recipientName,
                    "document" => [
                        "type" => $recipientDocumentType,
                        "number" => $recipientDocument,
                    ],
                ],
                "idempotencyKey" => $idempotencyKey,
                "baasPostbackUrl" => $callbackUrl,
            ]);

            if ($response->successful()) {
                $responseData = $response->json();

                $withdrawal->update([
                    'payment_id' => $responseData['id'] ?? $responseData['reference_id'] ?? null
                ]);

                Log::info('Saque AkadPay solicitado com sucesso: ' . json_encode($responseData));
                return true;
            } else {
                Log::error('Erro ao solicitar saque AkadPay: ' . $response->body());
                return false;
            }
        } else {
            Log::error('Saque não encontrado para processamento AkadPay');
            return false;
        }
    }

    private static function webhookAkadpay(Request $request)
    {
        $requestBody = $request->all();

        if (
            isset($requestBody['status']) &&
            (isset($requestBody['idTransaction']) || isset($requestBody['id']) || isset($requestBody['reference_id']))
        ) {

            $status = strtolower($requestBody['status']);
            $idTransaction = $requestBody['idTransaction'] ?? $requestBody['id'] ?? $requestBody['reference_id'];
            $typeTransaction = $requestBody['typeTransaction'] ?? $requestBody['transactionType'] ?? null;

            if ($status === 'paid' && $typeTransaction === 'PIX') {
                $transaction = Transaction::where('payment_id', $idTransaction)->where('status', 0)->first();

                if (!empty($transaction)) {
                    $payment = self::finalizePaymentAkadpay($idTransaction);
                    if ($payment) {
                        return response()->json(['message' => 'Depósito processado com sucesso'], 200);
                    } else {
                        return response()->json(['error' => 'Falha ao processar depósito'], 500);
                    }
                }
                return response()->json(['error' => 'Transação não encontrada'], 404);
            }

            if ($status === 'paid' && ($typeTransaction === 'PAYMENT' || $typeTransaction === null)) {
                $withdrawal = Withdrawal::where('payment_id', $idTransaction)->where('status', 0)->first();

                if (!empty($withdrawal)) {
                    if ($withdrawal->update(['status' => 1])) {
                        return response()->json(['message' => 'Saque processado com sucesso'], 200);
                    } else {
                        return response()->json(['error' => 'Falha ao processar saque'], 500);
                    }
                }

                $affiliateWithdrawal = AffiliateWithdraw::where('payment_id', $idTransaction)->where('status', 0)->first();

                if (!empty($affiliateWithdrawal)) {
                    if ($affiliateWithdrawal->update(['status' => 1])) {
                        return response()->json(['message' => 'Saque de afiliado processado com sucesso'], 200);
                    } else {
                        return response()->json(['error' => 'Falha ao processar saque de afiliado'], 500);
                    }
                }

                return response()->json(['error' => 'Saque não encontrado'], 404);
            }

            return response()->json(['error' => 'Tipo de transação não suportado'], 400);
        }

        return response()->json(['error' => 'Formato de requisição inválido'], 400);
    }

    private static function generateDepositAkadpay($idTransaction, $amount)
    {
        $userId = auth('api')->user()->id;
        $wallet = Wallet::where('user_id', $userId)->first();

        Deposit::create([
            'payment_id' => $idTransaction,
            'user_id'   => $userId,
            'amount'    => $amount,
            'type'      => 'pix',
            'currency'  => $wallet->currency,
            'symbol'    => $wallet->symbol,
            'status'    => 0
        ]);
    }

    private static function generateTransactionAkadpay($idTransaction, $amount, $id, $accept_bonus = false)
    {
        $setting = Core::getSetting();
        $token = bin2hex(random_bytes(16)); // token seguro

        Transaction::create([
            'payment_id' => $idTransaction,
            'user_id' => auth('api')->user()->id,
            'payment_method' => 'pix',
            'price' => $amount,
            'currency' => $setting->currency_code,
            'status' => 0,
            'idUnico' => $id,
            'accept_bonus' => $accept_bonus,
            'token' => $token, // token seguro
        ]);

        return $token;
    }


    public static function finalizePaymentAkadpay($idTransaction): bool
    {
        $transaction = Transaction::where('payment_id', $idTransaction)->where('status', 0)->first();
        $setting = Helper::getSetting();

        if (!empty($transaction)) {
            $user = User::find($transaction->user_id);
            $wallet = Wallet::where('user_id', $transaction->user_id)->first();

            if (!empty($wallet)) {
                // Verifica se é o primeiro depósito
                $checkTransactions = Transaction::where('user_id', $transaction->user_id)
                    ->where('status', 1)
                    ->count();

                if ($checkTransactions == 0 || empty($checkTransactions)) {
                    if ($transaction->accept_bonus) {
                        // Pagar o bônus de primeiro depósito
                        $bonus = Helper::porcentagem_xn($setting->initial_bonus, $transaction->price);
                        $wallet->increment('balance_bonus', $bonus);

                        if (!$setting->disable_rollover) {
                            $wallet->update(['balance_bonus_rollover' => $bonus * $setting->rollover]);
                        }
                    }
                }

                // Rollover do depósito
                if (!$setting->disable_rollover) {
                    $wallet->increment('balance_deposit_rollover', ($transaction->price * intval($setting->rollover_deposit)));
                }

                // Acumular bônus
                Helper::payBonusVip($wallet, $transaction->price);

                // Dinheiro direto para carteira de saque ou jogos
                if ($setting->disable_rollover) {
                    $wallet->increment('balance_withdrawal', $transaction->price);
                } else {
                    $wallet->increment('balance', $transaction->price);
                }

                if ($transaction->update(['status' => 1])) {
                    $deposit = Deposit::where('payment_id', $idTransaction)->where('status', 0)->first();

                    if (!empty($deposit)) {
                        // CPA para primeiro depósito
                        $affHistoryCPA = AffiliateHistory::where('user_id', $user->id)
                            ->where('commission_type', 'cpa')
                            ->first();

                        if (!empty($affHistoryCPA)) {
                            $affHistoryCPA->increment('deposited_amount', $transaction->price);

                            $sponsorCpa = User::find($user->inviter);
                            if (!empty($sponsorCpa) && $affHistoryCPA->status == 'pendente') {
                                if ($affHistoryCPA->deposited_amount >= $sponsorCpa->affiliate_baseline || $deposit->amount >= $sponsorCpa->affiliate_baseline) {
                                    $walletCpa = Wallet::where('user_id', $affHistoryCPA->inviter)->first();
                                    if (!empty($walletCpa)) {
                                        $walletCpa->increment('refer_rewards', $sponsorCpa->affiliate_cpa);
                                        $affHistoryCPA->update(['status' => 1, 'commission_paid' => $sponsorCpa->affiliate_cpa]);
                                    }
                                }
                            }
                        }

                        // Comissão percentual para níveis 1 e 2
                        if ($transaction->price >= $setting->cpa_percentage_baseline) {
                            $inviterN1 = User::find($user->inviter);

                            if (!empty($inviterN1)) {
                                $commissionN1 = $transaction->price * ($setting->cpa_percentage_n1 / 100);
                                $walletN1 = Wallet::where('user_id', $inviterN1->id)->first();
                                if (!empty($walletN1)) {
                                    $walletN1->increment('refer_rewards', $commissionN1);
                                }

                                // Nível 2
                                $inviterN2 = User::find($inviterN1->inviter);
                                if (!empty($inviterN2)) {
                                    $commissionN2 = $transaction->price * ($setting->cpa_percentage_n2 / 100);
                                    $walletN2 = Wallet::where('user_id', $inviterN2->id)->first();
                                    if (!empty($walletN2)) {
                                        $walletN2->increment('refer_rewards', $commissionN2);
                                    }
                                }
                            }
                        }

                        if ($deposit->update(['status' => 1])) {
                            $admins = User::where('role_id', 0)->get();
                            foreach ($admins as $admin) {
                                $admin->notify(new NewDepositNotification($user->name, $transaction->price));
                            }

                            return true;
                        }
                        return false;
                    }
                    return false;
                }
                return false;
            }
            return false;
        }
        return false;
    }
}
