@extends('adminlte::page')

@section('title', $title)

@section('content_header')
    <h1 class="font-bold"><i class="fas fa-clipboard-check"></i>&nbsp; {{$title}}</h1>
@stop

@section('content')
    <div class="container bg-gray-300 shadow-lg rounded-lg">
        <div class="row rounded-b-none rounded-t-lg shadow-xl bg-white">
            <h5 class="card-title p-2">
                <i class="fas fa-plus-circle"></i>&nbsp; Agregar Requisición:
            </h5>
        </div>
        <form action="{{ route('requisition.partida')}}" method="POST" enctype="multipart/form-data">
        @csrf
        <x-jet-input type="hidden" name="customer_id" value="{{ $Customers->id }}"/>
        <x-jet-input type="hidden" name="temp_internal_order_id" value="{{ $TempInternalOrders->id }}"/>
        <div class="row rounded-b-lg rounded-t-none mb-4 shadow-xl bg-gray-300">
            <div class="row p-4">
                <div class="col-sm-12 col-xs-12 shadow rounded-xl p4">
                    <div class="card">
                        <div class="card-body">
                            <section class="attachment-section mb-4" aria-labelledby="attachments-title">
                                <div class="attachment-heading">
                                    <div>
                                        <h2 id="attachments-title" class="h4 font-weight-bold mb-1">
                                            <i class="fas fa-paperclip text-primary"></i>&nbsp; Archivos de la requisición
                                        </h2>
                                        <p class="text-muted mb-0">Adjunta hasta 5 archivos relacionados con esta remisión.</p>
                                    </div>
                                    <span class="attachment-count" id="attachment-count">0 / 5 archivos</span>
                                </div>
                                <label for="requisition-files" class="attachment-dropzone" id="attachment-dropzone">
                                    <input id="requisition-files" type="file" name="files[]" multiple class="sr-only">
                                    <span class="attachment-icon"><i class="fas fa-cloud-upload-alt"></i></span>
                                    <span class="font-weight-bold">Arrastra tus archivos aquí</span>
                                    <span class="text-muted">o haz clic para seleccionarlos</span>
                                    <span class="attachment-hint">Puedes seleccionar hasta 5 archivos.</span>
                                </label>
                                <div id="attachment-error" class="text-danger mt-2" role="alert" aria-live="polite"></div>
                                <ul id="attachment-list" class="attachment-list list-unstyled mt-3 mb-0" aria-live="polite"></ul>
                                <p class="small text-muted mt-2 mb-0">
                                    La selección se envía al continuar. El guardado y la gestión permanente se habilitarán en el siguiente paso.
                                </p>
                            </section>

                            <div class="row">
                                <div class="col-sm-12 col-xs-12">
                                    <h1 class="h2 text-center font-bold text-xs uppercase">Direcciones de Entrega</h1>
                                    <div class="col-sm-12 col-xs-12 text-right p-3">
                                        <a href="{{ route('customers_shipping_address.show', $TempInternalOrders->id) }}" class="btn btn-green">
                                            <i class="fas fa-plus-circle"></i>&nbsp; Agregar Domicilio
                                        </a>
                                    </div>
                                    <div class="col-sm-12 col-xs-12 table-responsive">
                                        <table class="table tableshippingaddress table-striped text-xs font-medium">
                                            <thead>
                                                <tr class="text-center">
                                                    <th>Domicilio</th>
                                                    <th>Dirección</th>
                                                    <th>Colonia</th>
                                                    <th>C.P.</th>
                                                    <th>Select</th>
                                                    <th></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($CustomerShippingAddresses as $row)
                                                <tr class="text-center">
                                                    <td>{{$row->customer_shipping_alias}}</td>
                                                    <td>{{$row->customer_shipping_street.' '.$row->customer_shipping_outdoor}}</td>
                                                    <td>{{$row->customer_shipping_city}}</td>
                                                    <td>{{$row->customer_shipping_zip_code}}</td>
                                                    <td><input type="radio" required name="shipping_address" value="{{$row->id}}" 
                                                        @if ($row->customer_shipping_alias == 'DOMICILIO FISCAL')
                                                            checked
                                                        @endif>
                                                    </td>
                                                    <td class="w-5">
                                                        <div class="row">
                                                            <div class="col-6 text-center w-10">
                                                                {{-- @can('EDITAR DIRECCIONES') --}}
                                                                {{--  <a href="{{ route('customers_shipping_address.edit', $row->id)}}">
                                                                    <i class="fas fa-edit btn btn-blue w-9 h-9"></i></span>
                                                                </a>  --}}
                                                                {{-- @endcan --}}
                                                            </div>
                                                            <div class="col-6 text-center w-10">
                                                                {{-- @can('BORRAR DIRECCIONES') --}}
                                                                 <a class="DeleteReg" href="{{ route('customers_shipping_address.borrar', [$row->id, $TempInternalOrders->id]) }}" method="POST">
                                                                  
                                                                    <button type="button" onclick="return confirm('Are you sure?')" class="btn btn-red h-9 w-9">
                                                                        <i class="fas fa-trash items-center"></i>
                                                                    </button>
                                                                  </a>  
                                                                {{-- @endcan --}}
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        <x-jet-input-error for='shipping_address' />
                                    </div>
                                </div>
                            </div>
                            <div class="w-100">&nbsp;</div>
                            <div class="row">
                                <div class="col-sm-3 col-xs-12">
                                    <div class="form-group">
                                        <x-jet-label value="* Se Entrega" />
                                        <input type="radio" name="shipment" class="shipment_option" value="Sí" checked>&nbsp; Sí &nbsp; &nbsp;
                                        <input type="radio" name="shipment" class="shipment_option" value="No">&nbsp; No
                                        <x-jet-input-error for='shipment' />
                                    </div>
                                </div>
                            </div>
                            <div class="w-100"><hr></div>
                        </div>
                    
                <br><br><br>
                
            </div>
            <div class="col-12 text-right p-2 gap-2">
                {{--  <a href="{{ route('requisition.index')}}" class="btn btn-black mb-2">
                    <i class="fas fa-times fa-2x"></i>&nbsp;&nbsp; Cancelar
                </a>  --}}
                <button type="submit" class="btn btn-green mb-2">
                    <i class="fas fa-save fa-2x"></i>&nbsp; &nbsp; Siguiente
                </button>
            </div>
        </div>
        </form>
        
    </div>
@stop

@section('css')
<style>
    .attachment-section {
        padding: 1.5rem;
        border: 1px solid #e2e8f0;
        border-radius: .75rem;
        background: #fff;
    }
    .attachment-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    .attachment-count {
        flex: 0 0 auto;
        padding: .35rem .7rem;
        border-radius: 999px;
        background: #edf2ff;
        color: #3b5ccc;
        font-size: .85rem;
        font-weight: 600;
    }
    .attachment-dropzone {
        display: flex;
        min-height: 150px;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: .35rem;
        padding: 1.25rem;
        border: 2px dashed #b9c5d5;
        border-radius: .65rem;
        background: #f8fafc;
        cursor: pointer;
        transition: border-color .2s ease, background-color .2s ease;
    }
    .attachment-dropzone:hover,
    .attachment-dropzone.is-dragging {
        border-color: #4c6fff;
        background: #f1f5ff;
    }
    .attachment-icon {
        color: #4c6fff;
        font-size: 2rem;
    }
    .attachment-hint {
        color: #718096;
        font-size: .8rem;
    }
    .attachment-list li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .65rem .8rem;
        border: 1px solid #e2e8f0;
        border-radius: .5rem;
    }
    .attachment-file-name {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    @media (max-width: 575px) {
        .attachment-heading {
            flex-direction: column;
        }
    }
</style>
@stop

@section('js')
<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/tableitems.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/tableshipping_addresses.js') }}"></script>
<script>
    (function () {
        var input = document.getElementById('requisition-files');
        var dropzone = document.getElementById('attachment-dropzone');
        var list = document.getElementById('attachment-list');
        var count = document.getElementById('attachment-count');
        var error = document.getElementById('attachment-error');
        var selectedFiles = new DataTransfer();

        function formatSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(1) + ' MB';
        }

        function renderFiles() {
            list.innerHTML = '';
            count.textContent = selectedFiles.files.length + ' / 5 archivos';

            Array.prototype.forEach.call(selectedFiles.files, function (file, index) {
                var item = document.createElement('li');
                var info = document.createElement('span');
                var name = document.createElement('span');
                var size = document.createElement('small');
                var remove = document.createElement('button');

                info.className = 'd-flex flex-column overflow-hidden';
                name.className = 'attachment-file-name font-weight-bold';
                name.textContent = file.name;
                size.className = 'text-muted';
                size.textContent = formatSize(file.size);
                info.appendChild(name);
                info.appendChild(size);

                remove.type = 'button';
                remove.className = 'btn btn-sm btn-outline-danger';
                remove.setAttribute('aria-label', 'Quitar ' + file.name);
                remove.innerHTML = '<i class="fas fa-times"></i>';
                remove.addEventListener('click', function () {
                    var updatedFiles = new DataTransfer();
                    Array.prototype.forEach.call(selectedFiles.files, function (selected, selectedIndex) {
                        if (selectedIndex !== index) updatedFiles.items.add(selected);
                    });
                    selectedFiles = updatedFiles;
                    input.files = selectedFiles.files;
                    error.textContent = '';
                    renderFiles();
                });

                item.appendChild(info);
                item.appendChild(remove);
                list.appendChild(item);
            });
        }

        function addFiles(files) {
            error.textContent = '';
            if (selectedFiles.files.length + files.length > 5) {
                error.textContent = 'Solo puedes adjuntar un máximo de 5 archivos.';
                input.files = selectedFiles.files;
                return;
            }

            Array.prototype.forEach.call(files, function (file) {
                selectedFiles.items.add(file);
            });
            input.files = selectedFiles.files;
            renderFiles();
        }

        input.addEventListener('change', function () {
            addFiles(Array.prototype.slice.call(input.files));
        });

        ['dragenter', 'dragover'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
        });

        ['dragleave', 'drop'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');
            });
        });

        dropzone.addEventListener('drop', function (event) {
            addFiles(event.dataTransfer.files);
        });
    })();
</script>

@if (session('eliminar') == 'ok')
<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/confirm_delete_reg.js') }}"></script>
@endif

@if (session('error_delete') == 'ok')
<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/error_delete_reg.js') }}"></script>
@endif



@stop

