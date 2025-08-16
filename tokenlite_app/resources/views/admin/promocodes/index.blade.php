@extends('layouts.admin')
@section('content')
<div class="nk-block">
    <div class="card card-bordered">
        <div class="card-inner">
            <h5 class="title">Promo Codes</h5>
            <a href="{{ route('promocodes.create') }}" class="btn btn-primary mb-3">Add New</a>
            <table class="table">
                <thead><tr><th>Code</th><th>Bonus</th><th>Limit</th><th>Used</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach ($promocodes as $code)
                    <tr>
                        <td>{{ $code->code }}</td>
                        <td>{{ $code->bonus }}%</td>
                        <td>{{ $code->limit }}</td>
                        <td>{{ $code->used }}</td>
                        <td>
                            <a href="{{ route('promocodes.edit', $code->id) }}" class="btn btn-sm btn-warning">Edit</a>
                            <form action="{{ route('promocodes.destroy', $code->id) }}" method="POST" style="display:inline;">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
