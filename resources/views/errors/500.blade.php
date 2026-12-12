@extends('errors.layout')

@section('code', '500')

@section('icon')
    <i class="bi bi-cpu"></i>
@endsection

@section('title', 'Erro interno')

@section('message')
Ocorreu um erro inesperado no sistema. Tente novamente dentro de alguns instantes.
@endsection