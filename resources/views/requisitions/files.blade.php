@extends('adminlte::page')

@section('title', 'Archivos de la requisición')

@section('content_header')
    <h1 class="font-bold"><i class="fas fa-paperclip"></i>&nbsp; Archivos de la requisición {{ $requisition->invoice }}</h1>
@stop

@section('content')
    <div class="container bg-white shadow-sm rounded p-4">
        @if (empty($files))
            <p class="mb-0 text-muted">No hay archivos disponibles.</p>
        @else
            <ul class="list-group">
                @foreach ($files as $file)
                    <li class="list-group-item">
                        @if ($file['exists'])
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($file['path']) }}"
                               target="_blank"
                               rel="noopener noreferrer">
                                <i class="fas fa-file-download mr-2"></i>{{ $file['name'] }}
                            </a>
                        @else
                            <span class="text-danger">
                                <i class="fas fa-exclamation-triangle mr-2"></i>{{ $file['name'] }} (archivo no encontrado en storage)
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@stop
