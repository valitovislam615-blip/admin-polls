@extends('layouts.public')
@section('title', 'Информация об опросе')
@section('content')
    <h1>{{ $message }}</h1>
    @if(!empty($startsAt))
        <p class="desc">Опрос начнётся: <strong>{{ $startsAt }}</strong> (Asia/Almaty)</p>
    @endif
@endsection
