<div class="page-content">
    <div class="container">
        <div class="card content-area">
            <div class="card-innr">
                <div class="card-head d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">NowPayments <br class="d-block d-sm-none">Setting</h4>
                    <a href="{{ route('admin.payments.setup') }}" class="btn btn-sm btn-auto btn-outline btn-primary d-sm-inline-block"><em class="fas fa-arrow-left"></em><span class="d-none d-sm-inline-block">Back</span></a>
                </div>
                <div class="card-text wide-max-md">
                    <p>NowPayments is online crypto payment gateway that helps to accept payments from your contributors.</p>
                    <p>These currencies 'ETH', 'BTC', 'LTC', 'XRP', 'XLM', 'BCH', 'BNB', 'USDT', 'TRX', 'USDC', 'DASH', 'WAVES', 'XMR', 'BUSD', 'ADA', 'DOGE', 'SOL', 'UNI', 'LINK', 'CAKE' are supported.</p>
                </div>
                <div class="gaps-3x"></div>
                <div class="row">
                    <div class="col-12">
                        <form action="{{ route('admin.ajax.payments.update') }}" method="POST" class="payment_methods_form validate-modern">
                            @csrf
                            <input type="hidden" name="req_type" value="nowpayments">
                            <div class="row align-items-center">
                                <div class="col-sm col-md-3">
                                    <label class="card-title card-title-sm">Active or Deactive</label>
                                </div>
                                <div class="col-sm col-md-3">
                                    <div class="fake-class">
                                        <div class="input-wrap input-wrap-switch">
                                            <input class="input-switch" {{ $pmData->status == 'active' ? 'checked' : '' }} id="status" name="status" type="checkbox">
                                            <label for="status">
                                                <span class="over">Inactive</span><span>Active Gateway</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="gaps-1x"></div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="input-item input-with-label">
                                        <label class="input-item-label">Method Title</label>
                                        <div class="input-wrap">
                                            <input class="input-bordered" value="{{ $pmData->title }}" type="text" name="title" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-item input-with-label">
                                        <label class="input-item-label">Description</label>
                                        <div class="input-wrap">
                                            <input class="input-bordered" value="{{ $pmData->details }}" placeholder="You can send paymeny direct to our wallets; We will manually verify" type="text" name="details">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-6">
                                    <div class="input-item input-with-label">
                                        <label class="input-item-label">Fiat Price Currency</label>
                                        <div class="input-wrap">
                                            <select class="select select-block select-bordered" name="fiat_price_currency">
                                                @foreach($fiatPriceCurrencies as $fiatPriceCurrency)
                                                    <option {{ data_get($pmData, 'secret.fiat_price_currency') == $fiatPriceCurrency ? 'selected ' : '' }} value="{{ $fiatPriceCurrency }}">{{ strtoupper($fiatPriceCurrency) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <h5 class="card-title card-title-sm pdt-1x pdb-1x text-primary">API Credentials</h5>
                            <p>Enter your NowPayments API key and IPN secret to receive payments and verify automatically.</p>
                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="input-item input-with-label">
                                        <label class="input-item-label">API Key</label>
                                        <div class="input-wrap">
                                            <input class="input-bordered" name="nwp_api_key" autocomplete="off" value="{{ (is_demo_user() || is_demo_preview()) ? show_str($pmData->secret->liveApi, 10) : $pmData->secret->liveApi }}" type="text" placeholder="Enter your API Key">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="input-item input-with-label">
                                        <label class="input-item-label">API IPN Secret</label>
                                        <div class="input-wrap">
                                            <input class="input-bordered" name="nwp_ipn_secret" autocomplete="off" value="{{ (is_demo_user() || is_demo_preview()) ? show_str($pmData->secret->liveIpn, 10) : $pmData->secret->liveIpn }}" type="text" placeholder="Enter your IPN Secret">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-12">
                                    <div class="input-wrap input-wrap-switch">
                                        <input class="input-switch input-switch-sm" id="nwp-sandbox" {{ $pmData->secret->sandbox == '1' ? 'checked' : '' }} type="checkbox" name="nwp_sandbox">
                                        <label for="nwp-sandbox">
                                            Enable SandBox Mode
                                        </label>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="input-item input-with-label">
                                        <label class="input-item-label">Test API Key</label>
                                        <div class="input-wrap">
                                            <input class="input-bordered" name="nwp_sand_key" autocomplete="off" value="{{ (is_demo_user() || is_demo_preview()) ? show_str($pmData->secret->sandboxApi, 10) : $pmData->secret->sandboxApi }}" type="text" placeholder="Enter your Test API Key">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="input-item input-with-label">
                                        <label class="input-item-label">Test API IPN Secret</label>
                                        <div class="input-wrap">
                                            <input class="input-bordered" name="nwp_sand_ipn" autocomplete="off" value="{{ (is_demo_user() || is_demo_preview()) ? show_str($pmData->secret->sandboxIpn, 10) : $pmData->secret->sandboxIpn }}" type="text" placeholder="Enter your Test IPN Secret">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @if (!empty($currencies) && is_array($currencies))
                            <h5 class="card-title card-title-sm pdt-1x pdb-1x text-primary">Choose Coin Network</h5>
                            <p>You can select only one network against coin/currency from below.<br>All other currencies are supported only default network.</p>
                            <div class="row">
                                @foreach($currencies as $currency)
                                    @php
                                        $network = (isset($networks[$currency])) ? $networks[$currency] : false;
                                    @endphp
                                    @if(!empty($network) && is_array($network))
                                        <div class="col-lg-3 col-6">
                                            <div class="input-item input-with-label">
                                                <label class="input-item-label">{{ short_to_full($currency) }} ({{ strtoupper($currency) }})</label>
                                                <div class="input-wrap">
                                                    <select class="select select-block select-bordered" name="{{ $currency }}[network]">
                                                        @foreach($network as $type => $label)
                                                            <option {{ (isset($pmData->secret->extra->$currency->network) && $pmData->secret->extra->$currency->network==$type) ? 'selected ' : '' }} }} value="{{ $type }}">{{ __($label) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                            @endif
                            <div class="gaps-2x"></div>
                            <div class="d-flex pb-1">
                                <button class="btn btn-md btn-primary save-disabled" type="submit">UPDATE</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
