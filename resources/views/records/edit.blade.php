@extends('layouts.app')

@section('title', 'Edit & Verify ' . $record->shortCode())

@section('content')
    @include('records.partials.split-screen-form', ['record' => $record])
@endsection
