<div class="popup-body">
    <h4 class="popup-title">{{ __('Confirmation Your Payment') }}</h4>
    <div class="popup-content">
        @if($transaction)
        <a href="#" class="modal-close" data-dismiss="modal" aria-label="Close"><em class="ti ti-close"></em></a>
        @endif
        <form action="{{ route('payment.nowpayments.cancel') }}" method="POST" id="payment-confirm" class="validate-modern" autocomplete="off">
            @csrf
            @php
            $cur = strtolower($transaction->currency);
            $_CUR = strtoupper($cur) . strtoupper($network);
            $_gateway = ucfirst($transaction->payment_method);
            $wallet_icon = (in_array($cur, ['cad', 'aud', 'nzd', 'nad', 'kes', 'zar', 'clp', 'cop', 'jmd'])) ? 'usd' : (($cur=='egp') ? 'gbp' : $cur);
            $data = (object) $transaction->extra;
            $star = '';

            if (! empty($data->nowpayments_payment_response->pay_amount) && $data->nowpayments_payment_response->pay_amount > $transaction->amount) {
                $star = '*';
                $transaction->amount = $data->nowpayments_payment_response->pay_amount;
            }
            @endphp

            <input type="hidden" name="trnx_id" value="{{ $transaction->id }}">
            <p class="lead-lg text-primary">{!! __('Your Order no. :orderid has been placed successfully.', ['orderid' => '<strong>'.$transaction->tnx_id.'</strong>' ]) !!}</p>

            <p>{!! __('Please send :amount :currency to the address below.', ['amount' => '<strong class="text-primary">'.to_num($transaction->amount, 'max').'</strong>', 'currency' => '<strong class="text-primary">'.$_CUR.$star.'</strong>'])  !!} {!! __('The token balance will appear in your account only after your transaction gets approved by :gateway.', [ 'gateway' => '<strong>'.$_gateway.'</strong>' ]) !!}</p>
            <div class="pay-wallet-address pay-wallet-{{ $cur }}">
                <h6 class="text-head font-bold">{{ __('Make your payment to the below address') }}</h6>
                <p>
                <div class="row guttar-1px guttar-vr-15px">
                    <div class="col-sm-2">
                        <p class="text-center text-sm-left"><img title="{{ __("Scan QR code to payment.") }}" class="img-thumbnail" width="82" src="{{ route('public.qrgen', ['text'=> $address]) }}" alt=""></p>
                    </div>
                    <div class="col-sm-10">
                        <div class="fake-class pl-sm-3">
                            <p class="text-center text-sm-left mb-2"><strong>{{ __('Send Amount:') }}<br class="d-block d-sm-none">
                                <span class="fs-16 text-primary">{{ to_num($transaction->amount, 'max') . ' ' .$_CUR }}</span>
                            </strong></p>
                            <div class="copy-wrap mgb-0-5x">
                                <span class="copy-feedback"></span>
                                <em class="copy-icon ikon ikon-sign-{{ $wallet_icon }}"></em>
                                <input type="text" class="copy-address ignore" value="{{ $address }}" disabled="" readonly="">
                                <button type="button" class="copy-trigger copy-clipboard" data-clipboard-text="{{ $address }}"><em class="ti ti-files"></em></button>
                            </div>
                            @if ($payin_extra_id = data_get($transaction, 'extra.nowpayments_payment_response.payin_extra_id'))
                                <div class="input-note">
                                    <p>{{ __('MEMO') }}: <strong>{{ $payin_extra_id }}</strong></p>
                                </div>
                            @endif
                            <ul class="d-flex flex-wrap align-items-center guttar-20px guttar-vr-10px pt-2">
                                <li><a href="{{ route('user.transactions') }}" class="link">{{ __('View Transaction') }}</a></li>
                                <li><button type="submit" name="action" value="cancel" class="btn btn-cancel btn-danger-alt payment-cancel-btn payment-btn btn-simple">{{ __('Cancel Order') }}</button></li>
                            </ul>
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
</div>
<script type="text/javascript">
    (function($) {
        var $_p_form = $('form#payment-confirm'), _url = "{{ route('payment.nowpayments.notify') }}",
            _data = { tnx: {{ $transaction->id }}, notify: "{{ $mailed['notify'] }}", user: "{{ $mailed['user'] }}", system: "{{ $mailed['system'] }}" };
        if(_url && _data) { ajax_email(_url, _data); }
        if ($_p_form.length > 0) { purchase_form_submit($_p_form); }
        var clipboardModal = new ClipboardJS('.copy-trigger', { container: document.querySelector('.modal') });
        clipboardModal.on('success', function(e) { feedback(e.trigger, 'success'); e.clearSelection(); }).on('error', function(e) { feedback(e.trigger, 'fail'); });
    })(jQuery);
</script>
