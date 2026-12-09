@extends('layouts.app', ['title' => 'Editar Vigência — Reforma Tributária'])

@section('content')
<div class="mt-3">
    <div class="card border-0 shadow-sm modulo-form-card">
        <div class="card-header modulo-header-gradient py-3 px-4">
            <h4 class="mb-0 modulo-title d-flex align-items-center gap-2">
                <i class="ri-pencil-line"></i> Editar Vigência {{ $item->ano }} — Reforma Tributária
            </h4>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('contador-reforma-vigencias.update', $item->id) }}" method="POST">
                @csrf
                @method('PUT')
                @include('contador.reforma_vigencias._forms')
            </form>
        </div>
    </div>
</div>
@endsection

