@extends('errors.layout')

@section('code', '419')
@section('heading', 'A sessão expirou')
@section('message', 'Esteve muito tempo parada. Volta atrás, recarrega a página e tenta outra vez.')
@section('actions')
    <a href="javascript:history.back()" class="btn btn-outline-secondary">Voltar atrás</a>
@endsection
