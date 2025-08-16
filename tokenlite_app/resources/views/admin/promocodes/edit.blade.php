@extends('layouts.admin')
@section('content')
<div class="nk-block">
    <div class="card card-bordered">
        <div class="card-inner">
            <h5 class="title">Edit Promo Code</h5>
            <form method="POST" action="{{ route('promocodes.update', $promocode->id) }}">
                @csrf @method('PUT')
                <div class="form-group"><label>Code</label><input type="text" name="code" value="{{ $promocode->code }}" class="form-control" required></div>
                <div class="form-group"><label>Bonus (%)</label><input type="number" name="bonus" value="{{ $promocode->bonus }}" class="form-control" required></div>
                <div class="form-group"><label>Limit</label><input type="number" name="limit" value="{{ $promocode->limit }}" class="form-control"></div>
                <button type="submit" class="btn btn-primary">Update</button>
            </form>
        </div>
    </div>
</div>
@endsection
