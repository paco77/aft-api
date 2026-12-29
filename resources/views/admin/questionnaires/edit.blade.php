@extends('layouts.admin')

@section('header', 'Editar Cuestionario')

@section('content')
<div class="w-full max-w-[1500px] mx-auto">
    <div class="mb-4">
        <a href="{{ route('admin.questionnaires.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
            &larr; Volver a Cuestionarios
        </a>
    </div>

    <form action="{{ route('admin.questionnaires.update', $questionnaire) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.questionnaires._form', ['questionnaire' => $questionnaire])
    </form>
</div>
@endsection
