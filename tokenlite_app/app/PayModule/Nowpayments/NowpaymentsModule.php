<?php

namespace App\PayModule\Nowpayments;

/**
 * NowPayments Payment Method for TokenLite Application
 * To run this application, required TokenLite v1.8.0+ version.
 *
 * NowPayments Module
 *
 * @version 1.1.0
 * @since 1.0.0
 * @package TokenLite
 * @author Softnio
 *
 */

use Illuminate\Http\Request;
use App\Models\PaymentMethod;
use App\PayModule\ModuleHelper;
use App\PayModule\PmInterface;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

class NowpaymentsModule implements PmInterface
{
    const SLUG = 'nowpayments';
    const SUPPORT_CURRENCY = ['ETH', 'BTC', 'LTC', 'XRP', 'XLM', 'BCH', 'BNB', 'USDT', 'TRX', 'USDC', 'DASH', 'WAVES', 'XMR', 'BUSD', 'ADA', 'DOGE', 'SOL', 'UNI', 'LINK', 'CAKE'];
    const SUPPORTED_FIAT_CURRENCY_FROM = ['USD', 'BRL', 'EUR', 'GBP', 'NZD'];
    const MAX_PRICE_LIMITED_PAY_CURRENCY = ['KISHU', 'NWC', 'FTT', 'CHR', 'XYM', 'SRK', 'KLV', 'SUPER', 'OM', 'XCUR', 'NOW', 'SHIB', 'SAND', 'MATIC', 'CTSI', 'MANA', 'FRONT', 'FTM', 'DAO', 'LGCY'];
    const VERSION = '1.1.0';
    const APP_VERSION = '^1.8.0';

    public function currencies()
    {
        $support_cur = self::SUPPORT_CURRENCY;
        $currencies = array_map('strtolower', $support_cur);
        return $currencies;
    }

    public function networks($code=null)
    {
        $code = strtolower($code);
        $networks = [
            'bnb' => [
                'bsc' => 'BSC',
                'mainnet' => 'MAINNET',
            ],
            'usdt' => [
                'default' => 'OMNI',
                'trc20' => 'TRC20',
                'erc20' => 'ERC20',
                'bsc' => 'BSC',
            ],
            'busd' => [
                'default' => 'DEFAULT',
                'bsc' => 'BSC',
            ],
            'usdc' => [
                'default' => 'DEFAULT',
                'matic' => 'MATIC',
            ]
        ];

        if (isset($networks[$code])) {
            return $networks[$code];
        }
        return $networks;
    }

    /* @function routes()  @version v1.0  @since 1.0.0 */
    public function routes()
    {
        Route::post('callback/nowpayments', 'Nowpayments\NowpaymentsController@callback')->name('nowpayments.callback');

        Route::middleware(['auth', 'user', 'verify_user', 'g2fa'])->group(function () {
            Route::get('nowpayments/success', 'Nowpayments\NowpaymentsController@success')->name('nowpayments.success');
            Route::post('nowpayments/notify', 'Nowpayments\NowpaymentsController@email_notify')->name('nowpayments.notify');
            Route::post('nowpayments/cancel', 'Nowpayments\NowpaymentsController@cancel')->name('nowpayments.cancel');
        });
    }

    /* @function admin_views()  @version v1.0  @since 1.0.0 */
    public function admin_views()
    {
        $pmData = PaymentMethod::get_data(self::SLUG, true);
        $name = self::SLUG;
        return ModuleHelper::view('Nowpayments.views.card', compact('pmData', 'name'));
    }

    /* @function admin_views_details()  @version v1.0  @since 1.0.0 */
    public function admin_views_details()
    {
        $pmData = PaymentMethod::get_data(self::SLUG, true);
        $currencies = $this->currencies();
        $networks = $this->networks();
        $fiatPriceCurrencies = $this->getFiatCurrencies();
        return ModuleHelper::view('Nowpayments.views.admin', compact('pmData', 'currencies', 'networks', 'fiatPriceCurrencies'));
    }

    /* @function show_action()  @version v1.0  @since 1.0.0 */
    public function show_action()
    {
        $pmData = PaymentMethod::get_data(self::SLUG, true);
        $html = '<li class="pay-item"><div class="input-wrap">
                    <input type="radio" class="pay-check" Value="'.self::SLUG.'" name="pay_option" required="required" id="pay-'.self::SLUG.'" data-msg-required="'.__('Select your payment method.').'">
                    <label class="pay-check-label" for="pay-'.self::SLUG.'"><span class="pay-check-text" title="'.$pmData->details.'">'.$pmData->title.'</span><img class="pay-check-img" src="'.asset('assets/images/pay-nowpayments.png').'" alt="'.ucfirst(self::SLUG).'"></label>
                </div></li>';
        return [
            'currency' => $this->check_currency(),
            'html' => ModuleHelper::str2html($html)
        ];
    }

    /* @function check_currency()  @version v1.0  @since 1.0.0 */
    public function check_currency()
    {
        return self::SUPPORT_CURRENCY;
    }

    /* @function transaction_details()  @version v1.0  @since 1.0.0 */
    public function transaction_details($transaction)
    {
        return ModuleHelper::view('Nowpayments.views.tnx_details', compact('transaction'));
    }

    /* @function email_details()  @version v1.0  @since 1.0.0 */
    public function email_details($transaction)
    {
        $data = json_decode($transaction->extra);
        $pm = get_pm(self::SLUG, true);
        $address = (isset($data->result->address) ? $data->result->address : '');

        $pay_address = '<tr><td>Payment to Address</td><td>:</td><td><strong>'.$address.' ('.strtoupper($transaction->currency).')</strong></td></tr>';
    }

    /* @function create_transaction()  @version v1.0  @since 1.0.0 */
    public function create_transaction(Request $request)
    {
        $helper = new NowpaymentsPay();
        if (method_exists($helper, 'nwpay_pay')) {
            return $helper->nwpay_pay($request);
        }
        $response['msg'] = 'info';
        $response['message'] = __('messages.nothing');
        return $response;
    }

    /* @function payment_address()  @version v1.0  @since 1.0.0 */
    public function payment_address()
    {
        $text = 'To your connected nowpayments wallet';
        return $text;
    }

    /* @function save_data()  @version v1.0  @since 1.0.0 */
    public function save_data(Request $request)
    {
        $response['msg'] = 'info';
        $response['message'] = __('messages.nothing');
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'details' => 'required',
            'fiat_price_currency' => 'required',
            'nwp_api_key' => 'required',
            'nwp_ipn_secret' => 'required',
            'nwp_sand_key' => 'required',
            'nwp_sand_ipn' => 'required',
        ], [
            'nwp_api_key.required' => 'Nowpayments api key is required',
            'nwp_ipn_secret.required' => 'Nowpayments ipn secret is required',
            'nwp_sand_key.required' => 'Nowpayments test api key is required',
            'nwp_sand_ipn.required' => 'Nowpayments test ipn secret is required',
        ]);

        if ($validator->fails()) {
            $response['msg'] = 'warning';
            $response['message'] = $validator->errors()->first();
        } else {
            $old = PaymentMethod::get_single_data(self::SLUG);
            $currencies = $this->currencies();
            $networks = $this->networks();
            $extra = [];
            foreach ($currencies as $cur) {
                $network = (isset($networks[$cur])) ? $networks[$cur] : false;
                if (!empty($network) && is_array($network)) {
                    $extra[$cur] = $request->input($cur);
                }
            }
            $payments_data = [
                'fiat_price_currency' => $request->input('fiat_price_currency'),
                'liveApi' => $request->input('nwp_api_key'),
                'liveIpn' => $request->input('nwp_ipn_secret'),
                'sandboxApi' => $request->input('nwp_sand_key'),
                'sandboxIpn' => $request->input('nwp_sand_ipn'),
                'sandbox' => isset($request->nwp_sandbox),
                'extra' => $extra,
            ];
            $pmc = PaymentMethod::where('payment_method', 'nowpayments')->first();
            if (! $pmc) {
                $pmc = new PaymentMethod();
                $pmc->payment_method = 'nowpayments';
            }
            $pmc->title = $request->input('title');
            $pmc->description = $request->input('details');
            $pmc->status = isset($request->status) ? 'active' : 'inactive';
            $pmc->data = json_encode($payments_data);

            if ($pmc->save()) {
                $response['msg'] = 'success';
                $response['message'] = __('messages.update.success', ['what' => 'NowPayments payment info']);
            } else {
                $response['msg'] = 'error';
                $response['message'] = __('messages.update.failed', ['what' => 'NowPayments payment info']);
            }
        }

        return $response;
    }

    /* @function demo_data()  @version v1.0  @since 1.0.0 */
    public function demo_data()
    {
        $data = [
            'liveApi' => null,
            'liveIpn' => null,
            'sandboxApi' => null,
            'sandboxIpn' => null,
            'fiat_price_currency' => 'usd',
            'sandbox' => 0
        ];

        if (PaymentMethod::check(self::SLUG)) {
            $pmethod = new PaymentMethod();
            $pmethod->payment_method = self::SLUG;
            $pmethod->title = 'Pay with NowPayments';
            $pmethod->description = 'You can pay with via NowPayments gateway.';
            $pmethod->data = json_encode($data);
            $pmethod->status = 'inactive';
            $pmethod->save();
        }
    }

    public function getFiatCurrencies()
    {
        $fiatCurrencyFrom = array_map('strtolower', static::SUPPORTED_FIAT_CURRENCY_FROM);
        return array_intersect($fiatCurrencyFrom, active_currency());
    }
}
