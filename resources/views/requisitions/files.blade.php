@extends('adminlte::page')

@section('title', 'Archivos de la requisición')

@section('content_header')
    <h1 class="font-bold"><i class="fas fa-paperclip"></i>&nbsp; Archivos de la requisición {{ $requisition->invoice }}</h1>
@stop

@section('content')
    @php
        $files = collect(\App\Models\Requisition::FILE_FIELDS)
            ->map(function ($field) use ($requisition) {
                return $requisition->{$field};
            })
            ->filter()
            ->values();
    @endphp

    <div class="container bg-white shadow-sm rounded p-4">
        @if ($files->isEmpty())
            <p class="mb-0 text-muted">No hay archivos disponibles.</p>
        @else
            <ul class="list-group">
                @foreach ($files as $filePath)
                    <li class="list-group-item">
                        <a href="{{ \Illuminate\Support\Facades\Storage::url($filePath) }}"
                           target="_blank"
                           rel="noopener noreferrer">
                            <i class="fas fa-file-download mr-2"></i>{{ basename($filePath) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@stop
