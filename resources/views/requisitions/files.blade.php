@extends('adminlte::page')

@section('title', 'Archivos de la requisición')

@section('content_header')
    <h1 class="font-bold"><i class="fas fa-paperclip"></i>&nbsp; Archivos de la requisición {{ $requisition->invoice }}</h1>
@stop

@section('content')
    <div class="container bg-white shadow-sm rounded p-4">
        @if (session('delete_file'))
            <div class="alert alert-success">
                {{ session('delete_file') }}
            </div>
        @endif

        @if (empty($files))
            <p class="mb-0 text-muted">No hay archivos disponibles.</p>
        @else
            <ul class="list-group">
                @foreach ($files as $file)
                    <li class="list-group-item d-flex align-items-center justify-content-between">
                        <div>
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
                        </div>

                        <form action="{{ route('requisition.files.delete', [$requisition->id, $file['field']]) }}"
                              method="POST"
                              class="ml-3 DeleteFile">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="btn btn-danger btn-sm"
                                    title="Eliminar archivo"
                                    aria-label="Eliminar {{ $file['name'] }}"
                                    style="display:inline-flex !important;width:38px !important;height:38px !important;padding:0 !important;color:#ffffff !important;background-color:#dc3545 !important;border:1px solid #dc3545 !important;border-radius:0.375rem !important;align-items:center !important;justify-content:center !important;">
                                <i class="fas fa-trash-alt" style="color:#ffffff !important;font-size:14px !important;"></i>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@stop

@push('js')
    <script>
        document.querySelectorAll('.DeleteFile').forEach(form => {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const formElement = this;

                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "¡No podrás deshacer esta acción!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, eliminarlo',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        formElement.submit();
                    }
                });
            });
        });
    </script>
@endpush

@section('js')
<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/alert_delete_reg.js') }}"></script>
@stop
