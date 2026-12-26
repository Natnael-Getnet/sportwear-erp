@extends('errors.layout')

@section('code', '503')
@section('title', 'Down for maintenance')
@section('message', 'We\'re updating the system. Please check back in a few minutes.')

@section('actions')
    <button type="button" onclick="location.reload()" class="btn-primary">Try again</button>
@endsection
