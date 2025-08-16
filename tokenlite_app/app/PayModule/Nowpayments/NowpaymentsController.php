<?php

namespace App\PayModule\Nowpayments;

/**
 * NowPayments Payment Method for TokenLite Application
 * To run this application, required TokenLite v1.8.0+ version.
 *
 * NowPayments Controller
 *
 * @version 1.1.0
 * @since 1.0.0
 * @package TokenLite
 * @author Softnio
 *
 */

use App\Models\Transaction;
use Illuminate\Http\Request;
use App\PayModule\ModuleHelper;
use App\PayModule\Nowpayments\NowpaymentsPay;
use App\Http\Controllers\Controller;
use App\Models\IcoStage;
use Illuminate\Support\Facades\Validator;

class NowpaymentsController extends Controller
{
    private $instance;

    public function __construct()
    {
        $this->instance = new NowpaymentsPay();
    }
    public function success(Request $request)
    {
        if (method_exists($this->instance, 'nwpay_success')) {
            return $this->instance->nwpay_success($request);
        }
    }

    public function callback(Request $request)
    {
        if (method_exists($this->instance, 'nwpay_callback')) {
            return $this->instance->nwpay_callback($request);
        }
    }

    public function cancel(Request $request)
    {
        if (method_exists($this->instance, 'nwpay_cancel')) {
            return $this->instance->nwpay_cancel($request);
        }
    }

    public function email_notify(Request $request)
    {
        $tnx_id = isset($request->tnx) ? $request->tnx : false;
        $mail_type = isset($request->notify) ? $request->notify : false;

        if ($tnx_id && $mail_type) {
            $tnx = Transaction::where('id', $tnx_id)->where('user', auth()->user()->id)->first();
            if (empty($tnx)) {
                return false;
            }
            return ModuleHelper::enotify($tnx, $mail_type, $request);
        }
        return false;
    }
}
