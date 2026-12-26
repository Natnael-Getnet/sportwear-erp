@extends('errors.layout')

@section('code', '419')
@section('title', 'Session expired')
@section('message', 'The page was open too long, so your session expired. Refresh the page and submit again.')

@section('actions')
    <button type="button" onclick="history.back()" class="btn">Go back</button>
    <a href="{{ route('login') }}" class="btn-primary">Log in again</a>
@endsection
