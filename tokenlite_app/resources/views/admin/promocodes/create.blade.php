@extends('layouts.admin')
@section('content')
<div class="nk-block">
    <div class="card card-bordered">
        <div class="card-inner">
            <h5 class="title">Create Promo Code</h5>
            <form method="POST" action="{{ route('promocodes.store') }}">
                @csrf
                <div class="form-group"><label>Code</label><input type="text" name="code" class="form-control" required></div>
                <div class="form-group"><label>Bonus (%)</label><input type="number" name="bonus" class="form-control" required></div>
                <div class="form-group"><label>Limit</label><input type="number" name="limit" class="form-control"></div>
                <button type="submit" class="btn btn-primary">Save</button>
            </form>
        </div>
    </div>
</div>
@endsection
