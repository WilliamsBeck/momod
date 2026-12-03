@extends('layouts.app')

@section('title', 'Ubah Pengguna')

@section('content')
    <x-page-header title="Ubah pengguna" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('users.update', $user) }}">
                        @csrf
                        @method('PUT')
                        @include('users._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
