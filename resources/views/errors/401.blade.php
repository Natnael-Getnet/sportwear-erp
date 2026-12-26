@extends('errors.layout')

@section('code', '401')
@section('title', 'Not logged in')
@section('message', 'You need to log in to see this page.')

@section('actions')
    <a href="{{ route('login') }}" class="btn-primary">Log in</a>
@endsection
