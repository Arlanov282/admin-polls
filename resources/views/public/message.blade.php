@extends('public.layout')
@section('title', $message)
@section('content')
<div class="card card-body text-center">
    <h1 class="h4 mb-0">{{ $message }}</h1>
    @if (! empty($details))<p class="mt-2 mb-0">{{ $details }}</p>@endif
</div>
@endsection
