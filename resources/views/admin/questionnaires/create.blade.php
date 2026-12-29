@extends('layouts.admin')

@section('header', 'Crear Cuestionario')

@section('content')
<div class="w-full max-w-[1500px] mx-auto">
    <div class="mb-4">
        <a href="{{ route('admin.questionnaires.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
            &larr; Volver a Cuestionarios
        </a>
    </div>

    <form action="{{ route('admin.questionnaires.store') }}" method="POST">
        @csrf
        @include('admin.questionnaires._form', ['defaultType' => $defaultType])
    </form>
</div>
@endsection
