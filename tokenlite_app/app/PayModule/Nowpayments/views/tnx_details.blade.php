@php
$data = json_decode($transaction->extra);
$cur = strtolower($transaction->currency);
$_CUR = strtoupper($cur);
$_gateway = ucfirst($transaction->payment_method);
$star = '';

if (! empty($data->nowpayments_payment_response->pay_amount) && $data->nowpayments_payment_response->pay_amount > $transaction->amount) {
    $star = '*';
    $transaction->amount = $data->nowpayments_payment_response->pay_amount;
}
@endphp

<div class="modal fade" id="transaction-details" tabindex="-1">
    <div class="modal-dialog modal-dialog-md modal-dialog-centered">
        <div class="modal-content">
            @if($transaction)
            <a href="#" class="modal-close" data-dismiss="modal" aria-label="Close"><em class="ti ti-close"></em></a>
            @endif
            <div class="popup-body">
            @if($transaction)
                @if($transaction->status=='pending' || $transaction->status == 'onhold')
                    <h4 class="popup-title">{{__('Confirmation Your Payment')}}</h4>
                    <div class="content-area popup-content">
                        <form action="{{ route('payment.nowpayments.cancel') }}" method="POST" id="payment-confirm" class="validate" autocomplete="off">
                            @csrf
                            <input type="hidden" name="trnx_id" value="{{ $transaction->id }}">
                            <p class="lead-lg text-primary">{!! __('Your Order no. :orderid has been placed & waiting for payment.', ['orderid' => '<strong>'.$transaction->tnx_id.'</strong>' ]) !!}</p>
                            <p class="lead">{!! __('To receiving :token :symbol token, please make your payment of :amount :currency through :gateway. The token balance will appear in your account once we received your payment.', ['amount' => '<strong class="text-primary">'.to_num($transaction->amount, 'max').'</strong>', 'currency' => '<strong class="text-primary">'.$_CUR.$star.'</strong>', 'token' => '<strong><span class="token-total">'.$transaction->total_tokens.'<span></strong>', 'symbol' => '<strong class="text-primary">'.token('symbol').'</strong>', 'gateway' => '<strong>'.ucfirst($_gateway.'</strong>')]) !!}</p>
                            <div class="gaps-0-5x"></div>
                            <div class="pay-wallet-address pay-wallet-{{ $cur }}">
                                <h6 class="text-head font-bold">{{ __('Make your payment to the below address') }}</h6>
                                <div class="row guttar-1px guttar-vr-15px">
                                    @if(isset($transaction->payment_to))
                                    <div class="col-sm-3">
                                        <p class="text-center text-sm-left"><img title="{{ __("Scan QR code to payment.") }}" class="img-thumbnail" width="120" src="{{ route('public.qrgen', ['text'=> $transaction->payment_to]) }}" alt=""></p>
                                    </div>
                                    @endif
                                    <div class="col-sm-9">
                                        <div class="fake-class pl-sm-3">
                                            @if(isset($transaction->payment_to))
                                            <div class="copy-wrap mgb-0-5x">
                                                <span class="copy-feedback"></span>
                                                <em class="copy-icon ikon ikon-sign-{{ $cur }}"></em>
                                                <input type="text" class="copy-address ignore" value="{{ $transaction->payment_to }}" disabled="" readonly="">
                                                <button type="button" class="copy-trigger copy-clipboard" data-clipboard-text="{{ $transaction->payment_to }}"><em class="ti ti-files"></em></button>
                                            </div>
                                            @if ($payin_extra_id = data_get($data, 'nowpayments_payment_response.payin_extra_id'))
                                                <div class="input-note">
                                                    <p>{{ __('MEMO') }}: <strong>{{ $payin_extra_id }}</strong></p>
                                                </div>
                                            @endif
                                            @endif
                                            <ul class="d-flex flex-wrap align-items-center guttar-20px">
                                                <li class="pdt-1x pdb-1x"><button type="submit" name="action" value="cancel" class="btn btn-cancel btn-danger-alt payment-cancel-btn payment-btn btn-simple">{{__('Cancel Order')}}</button></li>
                                            </ul>
                                            <p class="mt-2"><a class="link" href="{{ route('payment.nowpayments.success', ['tnx' => $transaction->tnx_id]) }}">{{ __('Click here if you already paid') }}</a></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                        @if ($star)
                            <div class="gaps-3x"></div>
                            <div class="note note-plane note-light">
                                <p class="text-light">* {!! __('Total amount of payment includes :Gateway additional network fee.', ['gateway' => '<strong>'.$_gateway.'</strong>' ]) !!}</p>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="content-area popup-content">
                        @include('layouts.token-details', ['transaction' => $transaction, 'details' => true])
                    </div>
                @endif
            @else
            <div class="content-area popup-content text-center">
                <div class="status status-error">
                    <em class="ti ti-alert"></em>
                </div>
                <h3>{{__('Oops!!!')}}</h3>
                <p>{!! __("Sorry, seems there is an issues occurred and we couldn't process your request. Please contact us with your order no. :orderid, if you continue to having the issues.", ['orderid' => '<strong>'.$transaction->tnx_id.'</strong>']) !!}</p>
                <div class="gaps-2x"></div>
                <a href="#" data-dismiss="modal" data-toggle="modal" class="btn btn-light-alt">{{__('Close')}}</a>
                <div class="gaps-3x"></div>
            </div>
            @endif

            </div>
        </div>
    </div>
    <script type="text/javascript">
        (function($) {
            var $_p_form = $('form#payment-confirm');
            if ($_p_form.length > 0) { purchase_form_submit($_p_form); }

            var clipboardModal = new ClipboardJS('.copy-trigger', { container: document.querySelector('.modal') });
            clipboardModal.on('success', function(e) { feedback(e.trigger, 'success'); e.clearSelection(); }).on('error', function(e) { feedback(e.trigger, 'fail'); });
        })(jQuery);
    </script>
</div>
