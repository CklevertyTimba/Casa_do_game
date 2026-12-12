@extends('errors.layout')

@section('code', '419')

@section('heading', 'Sessão Expirada')

@section(
    'message',
    'Por motivos de segurança, a sua sessão expirou. Recarregue a página e tente novamente.'
)

@section('actions')
<a href="javascript:history.back()"
   class="btn btn-outline-light btn-home">
    <i class="bi bi-arrow-left"></i>
    Voltar
</a>
@endsection