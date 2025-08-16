<?php

namespace App\PayModule\Nowpayments;

/**
 * NowPayments Payment Method for TokenLite Application
 * To run this application, required TokenLite v1.8.0+ version.
 *
 * NowPayments Pay Class
 *
 * @version 1.1.0
 * @since 1.0.0
 * @package TokenLite
 * @author Softnio
 *
 */

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Notifications\TnxStatus;
use App\Helpers\ReferralHelper;
use App\Helpers\TokenCalculate as TC;
use Illuminate\Support\Facades\Log;
// Models
use App\Models\Setting;
use App\Models\IcoStage;
use App\Models\Transaction;
use App\Models\PaymentMethod;
use App\PayModule\ModuleHelper;
// Nowpayments API
use App\PayModule\Nowpayments\Library\NowpaymentsAPISdk;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class NowpaymentsPay
{
    public $payCurrency;
    public $network;

    /**
     * The attributes that are mass assignable.
     *
     * @version 1.0
     * @since 1.0.0
     * @return bool|NowpaymentsAPISdk
     */
    protected function npayApi()
    {
        $pm = PaymentMethod::get_data('nowpayments', true);

        if ($pm->status == 'active') {
            $apiKey = $pm->secret->sandbox ? $pm->secret->sandboxApi : $pm->secret->liveApi;
            return new NowpaymentsAPISdk($apiKey, $pm->secret->sandbox);
        }

        return false;
    }

    /**
     * Make Payment via NowPayments
     *
     * @version 1.1.0
     * @since 1.0.0
     * @return void
     */
    public function nwpay_pay(Request $request)
    {
        if (version_compare(phpversion(), '7.1', '>=')) {
            ini_set('precision', get_setting('token_decimal_max', 8));
            ini_set('serialize_precision', -1);
        }
        $return['msg'] = 'info';
        $return['message'] = __('messages.nothing');
        $validator = Validator::make($request->all(), [
            'agree' => 'required',
        ], [
            'agree.required' => __('messages.agree')
        ]);
        if ($validator->fails()) {
            if ($validator->errors()->has('agree')) {
                $msg = $validator->errors()->first();
            } else {
                $msg = __('messages.form.wrong');
            }

            $return['msg'] = 'warning';
            $return['message'] = $msg;
        } else {
            $tc = new TC();
            $tokens = $request->input('pp_token');
            $calc_token = $tc->calc_token($tokens, 'array');
            $cur_price = $tc->get_current_price();
            $exrate = Setting::exchange_rate($cur_price, 'array');

            $currency = strtolower($request->input('pp_currency'));
            $base_currency = strtolower(base_currency());
            $currency_rate = isset($exrate['fx'][$currency]) ? $exrate['fx'][$currency] : 0;
            $base_currency_rate = isset($exrate['base']) ? $exrate['base'] : 0;
            $all_currency_rate = isset($exrate['except']) ? json_encode($exrate['except']) : json_encode([]);

            $trnx_data = [
                'token' => round($tokens, min_decimal()),
                'bonus_on_base' => round($calc_token['bonus-base'], min_decimal()),
                'bonus_on_token' => round($calc_token['bonus-token'], min_decimal()),
                'total_bonus' => round($calc_token['bonus'], min_decimal()),
                'total_tokens' => round($calc_token['total'], min_decimal()),
                'base_price' => round($calc_token['price']->base, max_decimal()),
                'amount' => round($calc_token['price']->$currency, max_decimal()),
            ];
            $save_data = [
                'created_at' => Carbon::now()->toDateTimeString(),
                'tnx_id' => set_id(rand(100, 999), 'trnx'),
                'tnx_type' => 'purchase',
                'tnx_time' => Carbon::now()->toDateTimeString(),
                'tokens' => $trnx_data['token'],
                'bonus_on_base' => $trnx_data['bonus_on_base'],
                'bonus_on_token' => $trnx_data['bonus_on_token'],
                'total_bonus' => $trnx_data['total_bonus'],
                'total_tokens' => $trnx_data['total_tokens'],
                'stage' => active_stage()->id,
                'user' => Auth::id(),
                'amount' => $trnx_data['amount'],
                'base_amount' => $trnx_data['base_price'],
                'base_currency' => $base_currency,
                'base_currency_rate' => $base_currency_rate,
                'currency' => $currency,
                'currency_rate' => $currency_rate,
                'all_currency_rate' => $all_currency_rate,
                'payment_method' => 'nowpayments',
                'receive_currency' => $currency,
                'details' => 'Tokens Purchase',
                'status' => 'new',
            ];
            $return['msg'] = 'info';
            $return['message'] = 'Submitted!';
            $_tnx = Transaction::create($save_data);
            $_tnx->tnx_id = set_id($_tnx->id, 'trnx');
            $_tnx->save();
            $_tnx->refresh();

            try {
                // Create actual transaction in NowPayments;
                if (
                    $this->checkApi()
                    && $this->checkCurrency($_tnx)
                    && $this->checkMinPayment($_tnx)
                    && $this->checkMaxPayment($_tnx)
                ) {
                    $address = $this->getPayAddress($_tnx);
                    if (filled($address)) {
                        $return['msg'] = 'success';
                        $return['message'] = __('messages.trnx.created');
                        IcoStage::token_add_to_account($_tnx, 'add');
                        $mailed = ['notify' => 'order-placed', 'user' => 'submit-online-user', 'system' => 'placed-admin'];
                        $return['modal'] = ModuleHelper::view('Nowpayments.views.success', ['transaction'=> $_tnx, 'address' => $address, 'network' => $this->network, 'mailed' => $mailed], false);
                    }
                }
            } catch (\Exception $e) {
                    $return['msg'] = 'error';
                    $return['message'] = $e->getMessage();
                    $_tnx->delete();
                    Log::warning("Nowpayments: ".$return['message']);
            }
        }

        if ($request->ajax()) {
            return response()->json($return);
        }
        return back()->with([$return['msg'] => $return['message']]);
    }

    /**
     * Success Callback Payment via NowPayments
     *
     * @version 1.0.0
     * @since 1.0.0
     * @return void
     */
    public function nwpay_success(Request $request)
    {
        if (!empty($request->tnx)) {
            $transaction = Transaction::where('tnx_id', strtoupper($request->tnx))
                                        ->where('user', auth()->id())
                                        ->where('payment_method', 'nowpayments')
                                        ->first();

            if (filled($transaction)) {
                $payment_id = data_get($transaction, 'payment_id');
                $api = $this->npayApi();

                if ($api && $payment_id) {
                    try {
                        $payment = json_decode($api->getPaymentStatus($payment_id), true);
                        $request->merge($payment);
                        $this->processPaymentStatus($request);
                    } catch (\Exception $e) {
                        Log::error("NOWPAYMENTS_SUCCESS", [$e->getMessage()]);
                    }
                } else {
                    return redirect(route('user.transactions'))->with(['warning'=> __('Unable to connect with Nowpayments service.'), 'modal'=>'danger']);
                }

                $transaction->refresh();
                $status = data_get($transaction, 'status');
                if ($status == 'approved') {
                    return redirect(route('user.transactions'))->with(['success'=>__('Thanks for payment and purchase tokens! Check your token balance in your account.'), 'modal'=>'success']);
                }

                return redirect(route('user.transactions'))->with(['warning'=> 'We are sorry, your payment is not finished yet on Nowpayments.', 'modal'=>'danger']);
            }

            return redirect(route('user.transactions'))->with(['info' => 'Sorry! we unable to process your request.']);
        }

        return redirect(route('user.transactions'))->with(['info'=> __('messages.form.wrong') ]);
    }

    /**
     * Cancel Payment via NowPayments
     *
     * @version 1.0.0
     * @since 1.0.0
     * @return void
     */
    public function nwpay_cancel(Request $request)
    {
        $response['msg'] = 'info';
        $response['message'] = __('messages.nothing');
        $validator = Validator::make($request->all(), [
            'trnx_id' => 'required',
        ], [
            'trnx_id.required' => __('messages.trnx.required'),
        ]);

        if ($validator->fails()) {
            if ($validator->errors()->has('trnx_id')) {
                $msg = $validator->errors()->first();
            } else {
                $msg = __('messages.form.wrong');
            }

            $response['msg'] = 'warning';
            $response['message'] = $msg;
        } else {
            $tnxns = Transaction::where('id', $request->input('trnx_id'))->where('user', auth()->id())->first();

            if (empty($tnxns)) {
                $response['msg'] = 'error';
                $response['message'] = __("messages.trnx.notfound");
                if ($request->ajax()) {
                    return response()->json($response);
                }
                return back()->with([$response['msg'] => $response['message']]);
            }

            $_old_status = $tnxns->status;
            if ($_old_status == 'canceled' || $_old_status == 'deleted' || $_old_status == 'approved') {
                $response['msg'] = 'warning';
                $response['message'] = __("Your transaction is already :status. Sorry, we're unable to proceed the transaction.", ['status' => $_old_status]);
            } else {
                $tnxns->status = 'canceled';
                $tnxns->save();

                IcoStage::token_add_to_account($tnxns, 'sub');
                if ($tnxns) {
                    try {
                        if (get_emailt('order-canceled-admin', 'notify') == 1) {
                            notify_admin($tnxns, 'canceled-admin');
                        }
                    } catch (\Exception $e) {
                        $response['error'] = $e->getMessage();
                    }
                    $response['msg'] = 'warning';
                    $response['message'] = __('messages.trnx.canceled_own');
                    $response['modal'] = view('modals.payment-canceled', compact('tnxns'))->render();
                }
            }
        }

        if ($request->ajax()) {
            return response()->json($response);
        }
        return back()->with([$response['msg'] => $response['message']]);
    }

    /**
     * Callback Payment via NowPayments
     *
     * @version 1.0.0
     * @since 1.0.0
     * @return void
     */
    public function nwpay_callback(Request $request)
    {
        try {
            if (ini_get('serialize_precision') > 12) {
                ini_set('serialize_precision', -1);
            }
            $error_msg = "Unknown error";
            $auth_ok = $finish_ok = false;
            $pmData = PaymentMethod::get_data('nowpayments', false);
            $ipn_secret = data_get($pmData, 'sandbox') === false ? data_get($pmData, 'liveIpn') : data_get($pmData, 'sandboxIpn');

            if ($request->hasHeader('X-NOWPAYMENTS-SIG')) {
                $request_json = $request->getContent();

                if (!empty($request_json) && is_json($request_json)) {
                    $received_hmac = $request->header('X-NOWPAYMENTS-SIG');
                    $request_data = json_decode($request_json, true);

                    $sorted_data = $this->sortRecursive($request_data);
                    $sorted_request_json = json_encode($sorted_data, JSON_UNESCAPED_SLASHES);
                    $hmac = hash_hmac("sha512", $sorted_request_json, trim($ipn_secret));

                    $payment_status = $request->input('payment_status') ? $request->input('payment_status') : $request_data['payment_status'];

                    if ($hmac == $received_hmac) {
                        $auth_ok = true;
                    } else {
                        if ($payment_status == 'finished') {
                            $finish_ok = true;
                        } else {
                            $error_msg = $request->input('order_id') . ' - ' . $request->input('payment_id') . ' - ' . $request->input('payment_status');
                        }
                    }
                } else {
                    $error_msg = 'Error reading POST data';
                }
            } else {
                $error_msg = 'No HMAC signature sent.';
            }

            if ($auth_ok) {
                return $this->handleIpnTransaction($request);
            }
            if ($finish_ok) {
                return $this->handleIpnOnFinish($request);
            }

            throw new \Exception($error_msg);
        } catch (\Exception $e) {
            Log::error("NOWPAYMENTS_IPN", [$e->getMessage()]);
        }
    }

    /**
     * Success Callback Payment via NowPayments
     *
     * @version 1.0.0
     * @since 1.0.0
     * @return void
     */
    private function handleIpnOnFinish($request)
    {
        $payment_id = !empty($request->input('payment_id')) ? $request->input('payment_id') : data_get($request, 'payment_id');
        $request_json = $request->getContent();
        $request_data = json_decode($request_json, true);
        $payment_id = empty($payment_id) ? data_get($request_data, 'payment_id') : $payment_id;

        if (!empty($payment_id)) {
            $pay_id = (string) $payment_id;
            $transaction = Transaction::where('payment_id', $pay_id)->where('payment_method', 'nowpayments')->first();

            if (filled($transaction)) {
                $api = $this->npayApi();

                if ($api && $pay_id) {
                    try {
                        $payment = json_decode($api->getPaymentStatus($pay_id), true);
                        // Log::info('NP_ON_FINISH_PAY', [$payment]);
                        if (data_get($payment, 'payment_status') == 'finished') {
                            $this->processPaymentStatus($request);
                        }
                    } catch (\Exception $e) {
                        Log::error("NOWPAYMENTS_FINISH", [$e->getMessage()]);
                    }
                }
            }
        }
    }


    /**
     * Send Email to Admin for Canceled Transaction
     *
     * @version 1.0
     * @since 1.0.0
     * @return void
     */
    protected function send_cancel_email($transaction)
    {
        $chk_mail_stat = is_mail_disable($transaction->tnxUser);
        if (!$chk_mail_stat) {
            $transaction->tnxUser->notify((new TnxStatus($transaction, 'canceled-user')));
        }
        if (get_emailt('order-rejected-admin', 'notify') == 1) {
            notify_admin($transaction, 'rejected-admin');
        }
    }

    private function checkApi()
    {
        $message = __('Nowpayments is not available for now.');

        try {
            $api = $this->npayApi();

            if ($api) {
                $message = data_get(json_decode($api->status()), 'message');

                if ($message == "OK") {
                    return true;
                }
            }
        } catch (\Exception $e) {
            $message = $e->getMessage();
        }

        throw new \Exception($message);
    }

    private function checkCurrency($transaction)
    {
        $message = __('Nowpayments is not available for now.');

        try {
            $api = $this->npayApi();

            if ($api) {
                $currencies = data_get(json_decode($api->getCurrencies()), 'currencies') ?: [];

                if (in_array($this->getPayCurrency($transaction), $currencies)) {
                    return true;
                }

                $message = __('Sorry, right now selected payment currency is not available on NOWPayments.');
            }

        } catch (\Exception $e) {
            $message = $e->getMessage();
        }

        throw new \Exception($message);
    }

    private function getPayCurrency($transaction)
    {
        if (blank($this->payCurrency)) {
            $tnx_currency_lower = strtolower($transaction->currency);
            $network = $this->getNetwork($tnx_currency_lower);
            $this->payCurrency = $tnx_currency_lower . $network;
        }

        return $this->payCurrency;
    }

    private function getNetwork($currency)
    {
        if (blank($this->network)) {
            $pm = PaymentMethod::get_data('nowpayments', true);
            $config_network = data_get($pm, 'secret.extra.' . $currency . '.network');
            $this->network = ($config_network == 'default') ? '' : $config_network;
        }

        return $this->network;
    }

    private function checkMinPayment($transaction)
    {
        $message = __('Nowpayments is not available for now.');

        try {
            $api = $this->npayApi();
            if ($api) {
                $minPay = json_decode($api->getMinimumPaymentAmount(['currency_from' => $this->getPayCurrency($transaction)]));
                $min_amount = data_get($minPay, 'min_amount');

                if ($transaction->amount >= $min_amount) {
                    return true;
                }
                $message = __("Sorry, the minimum amount of :amount :currency is required to deposit funds.", ['amount' => to_num($min_amount, $transaction->tnx_currency, 'max'), 'currency' => strtoupper($transaction->currency)]);
            }
        } catch (\Exception $e) {
            $message = $e->getMessage();
        }

        throw new \Exception($message);
    }

    private function checkMaxPayment($transaction)
    {
        $message = __('Nowpayments is not available for now.');

        try {
            $currency = strtoupper($transaction->currency);

            if (in_array($currency, NowpaymentsModule::MAX_PRICE_LIMITED_PAY_CURRENCY)) {
                $api = $this->npayApi();

                if ($api) {
                    $estimatePrice = json_decode($api->getEstimatePrice([
                        'amount' => $transaction->amount,
                        'currency_from' => $currency,
                        'currency_to' => 'usd'
                    ]));
                    $estimatedAmount = data_get($estimatePrice, 'estimated_amount');
                    $max = 2000;

                    if ($estimatedAmount <= $max) {
                        return true;
                    }

                    $message = __('Maximum :amount :currency equivalent can be deposited via Nowpayments.', ['amount' => to_num($max), 'currency' => 'USD']);
                }

            } else {
                return true;
            }
        } catch (\Exception $e) {
            $message = $e->getMessage();
        }

        throw new \Exception($message);
    }

    private function getPayAddress($transaction)
    {
        $address = data_get($transaction->extra, 'nowpayments_payment_response.pay_address');

        if (blank($address)) {
            $pmData = PaymentMethod::get_data('nowpayments', false);
            $priceCurrency = data_get($pmData, 'fiat_price_currency');
            $params = $this->getPaymentParams($transaction, $priceCurrency);
            try {
                $api = $this->npayApi();

                if ($api) {
                    $payment = json_decode($api->createPayment($params));

                    if (data_get($payment, 'status') === false) {
                        Log::error("NOWPAYMENTS_STATUS", [data_get($payment, 'message')]);
                        return;
                    }

                    $address = data_get($payment, 'pay_address');

                    if (filled(data_get($payment, 'payment_id')) && filled($address)) {
                        $transaction->payment_id = data_get($payment, 'payment_id');
                        $transaction->payment_to = $address;
                        $transactionExtra = $transaction->extra;
                        $transactionExtra['nowpayments_payment_response'] = $payment;
                        $transactionExtra['pay_meta']['network'] = $this->getNetwork($transaction->currency);
                        $transaction->extra = $transactionExtra;
                        $transaction->status = 'pending';
                        $transaction->save();

                        return $address;
                    }
                }
            } catch (\Exception $e) {
                if ($e->getCode() >= 500) {
                    Log::error('NOWPAYMENTS_SERVER_ERROR', [$e->getMessage()]);
                } else {
                    Log::error('NOWPAYMENTS_PAYMENT', [$e->getMessage()]);
                }
            }
        }

        return $address;
    }

    private function getPaymentParams($transaction, $priceCurrency)
    {
        $params = [
            'price_amount'      => $this->getPriceAmount($transaction, $priceCurrency),
            'price_currency'    => strtolower($priceCurrency),
            'pay_currency'      => $this->getPayCurrency($transaction),
            'pay_amount'        => $transaction->amount,
            'ipn_callback_url'  => route('payment.nowpayments.callback'),
            'order_id'          => $transaction->tnx_id,
            'order_description' => 'Deposit ' . to_num($transaction->amount) . ' ' . $transaction->currency,
        ];

        return $params;
    }

    private function getPriceAmount($transaction, $priceCurrency)
    {
        $price = $transaction->base_amount;

        if ($transaction->base_currency != $priceCurrency) {
            $price = $this->get_fx_rate($transaction->base_currency, $priceCurrency, $price);
        }

        return number_format((float)$price, 2, '.', '');
    }

    private function handleIpnTransaction(Request $request)
    {
        try {
            $this->processPaymentStatus($request);

            return;
        } catch (\Exception $e) {
            Log::error("NOWPAYMENTS_IPN_TRANSACTION", [$e->getMessage()]);
        }
    }

    private function processPaymentStatus($request)
    {
        $where = $request->has('tnx') ? 'tnx_id' : 'payment_id';
        $the_id = $request->has('tnx') ? $request->tnx : (string) $request->payment_id;

        $transaction = Transaction::where($where, $the_id)->where('payment_method', 'nowpayments')->first();
        // Log::info('NP_PSTATUS', [$where, $the_id, $transaction]);

        if (filled($transaction)) {
            if ($transaction->status == 'approved' || $transaction->status == 'rejected' || $transaction->status == 'canceled') {
                return;
            }

            if (data_get(json_decode($transaction->extra), 'nowpayments_payment_response.pay_currency') != $request->pay_currency) {
                return;
            }

            if (in_array($request->payment_status, ["failed", "refunded", "expired"])) {
                $transaction->status = 'rejected';
                $transaction->save();
                IcoStage::token_add_to_account($transaction, 'sub');
                $this->send_cancel_email($transaction);

                return;
            }

            if ($request->payment_status == "finished") {
                $_old_status = $transaction->status;
                $transaction->status = 'approved';
                $transaction->receive_amount = $request->actually_paid ?: $request->pay_amount;
                $transaction->receive_currency = $request->pay_currency;
                $transaction->tnx_time = Carbon::parse($request->created_at)->format('Y-m-d H:i:s');
                $extra = json_decode($transaction->extra, true);
                $extra['nowpayments_ipn'] = $request->all();
                $transaction->extra = $extra;
                $transaction->checked_by = json_encode(['name'=>'Nowpayments']);
                $transaction->checked_time = now();
                $transaction->save();

                if ($transaction->status == 'approved' && is_active_referral_system()) {
                    $referral = new ReferralHelper($transaction);
                    $referral->addToken('refer_to');
                    $referral->addToken('refer_by');
                }
                IcoStage::token_add_to_account($transaction, null, 'add');
                if ($transaction->status == 'approved' && $_old_status != 'approved') {
                    try {
                        $chk_mail_stat = is_mail_disable($transaction->tnxUser);
                        if (!$chk_mail_stat) {
                            $transaction->tnxUser->notify((new TnxStatus($transaction, 'successful-user')));
                        }
                        if (get_emailt('order-successful-admin', 'notify') == 1) {
                            notify_admin($transaction, 'successful-admin');
                        }
                    } catch (\Exception $e) {
                        //
                    }
                }

                return;
            }
        }
    }

    private function calc_rate($rateFm, $rateTo, $amount = 1)
    {
        $rate   = ($amount / $rateFm);
        $amount = $rateTo * $rate;

        return $amount;
    }


    private function get_fx_rate($from, $to, $amount = 1)
    {
        $rates = get_exc_rate();

        if (isset($rates[$from]) && isset($rates[$to])) {
            $amount = $this->calc_rate($rates[$from], $rates[$to], $amount);
            return to_num_round($amount);
        }

        return 0.0;
    }

    protected function sortRecursive($data)
    {
        if (is_array($data)) {
            ksort($data);
            foreach ($data as &$value) {
                $value = $this->sortRecursive($value);
            }
        } elseif (is_object($data)) {
            $array = (array) $data;
            ksort($array);
            foreach ($array as &$value) {
                $value = $this->sortRecursive($value);
            }
            $data = (object) $array;
        }
        return $data;
    }
}
