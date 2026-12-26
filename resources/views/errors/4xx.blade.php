{{-- Fallback for any 4xx code that has no page of its own. --}}
@extends('errors.layout')

@section('code', $exception->getStatusCode())
@section('title', 'Request error')
@section('message', 'Something is wrong with this request. Go back and try again.')
