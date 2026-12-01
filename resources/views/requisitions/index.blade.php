@extends('adminlte::page')

@section('title', $title)

@section('content_header')
    <h1 class="font-bold"><i class="fa-solid fa-clipboard-check"></i>&nbsp; {{$title}} </h1>
    <script src="/Scripts/jquery.dataTables.js"></script>
<script src="/Scripts/dataTables.bootstrap.js"></script>
    
@stop

@section('content')
    <div class="container-flex m-1 bg-gray-300 shadow-lg rounded-lg">
        <div class="row p-3 m-2 rounded-lg shadow-xl bg-white">
            <div class="col-sm-12 text-right">
            <a href="{{ route('reports.generate',[0,'resumen_pedido',0])}}" class="btn btn-blue">
                    <i class="fa-solid fa-eye"></i>&nbsp; Resumen
                </a>
                @can('CREAR REQUISICION')
                <a href="{{ route('par_requisition.create',$type)}}" class="btn btn-green">
                    <i class="fa-solid fa-plus-circle"></i>&nbsp; Nuevo
                </a>
                @endcan
            </div>
            <div class="w-100">&nbsp;</div>
            <div class="col-6 col-sm-12 table-responsive">
                <table class="table tableinternalorders table-striped text-xs font-medium">
                    <thead>
                        <tr class="text-center">
                            <th>ID</th>
                            <th>Folio</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Clave</th>
                            <th>Requisitor</th>
                            <th>Estatus</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($Requisitions as $row)
                        <tr class="text-center">
                            <td>{{$row->id}}</td>
                            <td>{{$row->invoice}}</td>
                            <td>{{date('d-m-Y', strtotime($row->date)) }}</td>
                            <td>{{$row->customer}}</td>
                            <td>{{$row->clave}}</td>
                            <td>{{$row->requisitor}}</td>
                            <td>{{$row->status}}</td>
                            <td class="w-15">
                                <div class="row">
                                    <div class="col-6 text-center w-10">
                                        @can('VER REQUISICION')
                                        <a href="{{ route('requisition.show', $row->id)}}">
                                            <i class="fa-solid fa-eye btn btn-blue  "></i></span>
                                        </a>
                                        @endcan
                                    </div>
                                    @can('VER REQUISICION')
                                        <div class="col-6 text-center w-10">
                                            <a href="{{ route('requisition.files', $row->id) }}"
                                               class="btn btn-blue"
                                               title="Ver archivos adjuntos"
                                               aria-label="Ver archivos adjuntos de la requisición {{ $row->invoice }}">
                                                <i class="fas fa-paperclip"></i>
                                            </a>
                                        </div>
                                    @endcan
                                    @if($row->status == 'CAPTURADO')
                                    <div class="col-6 text-center w-10">
                                        
                                        @can('BORRAR REQUISICION')
                                        <form class="DeleteReg" action="{{route('requisition.destroy', $row->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-red ">
                                                <i class="fa-solid fa-trash items-center"></i>
                                            </button>
                                        </form>
                                        @endcan
                                        
                                    </div>@endif
                                    @if($row->status == 'autorizado')
                                    <div class="col-6 text-center w-10">
                                        <form action="{{ route('requisition.pagos', $row->id) }}" method="POST">
                                            @csrf
                                            <x-jet-input type="hidden" name="order_id" value="{{ $row->id}}"/>
                                            <button type="submit" class="btn btn-green">
                                                <i class="fa-solid fa-percent items-center"></i>
                                            </button>
                                        </form>
                                       
                                        @can('BORRAR PEDIDO AUTORIZADO')
                                        <form class="DeleteReg" action="{{route('requisition.destroy', $row->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-red ">
                                                <i class="fa-solid fa-trash items-center"></i>
                                            </button>
                                        </form>
                                        @endcan

                                    </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@stop

@section('css')
    
@stop

@section('js')
<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/tablecatalogointernal_orders.js') }}"></script>

<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/alert_delete_reg.js') }}"></script>

@if (session('create_reg') == 'ok')
<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/confirm_create_reg.js') }}"></script>
@endif

@if (session('eliminar') == 'ok')
<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/confirm_delete_reg.js') }}"></script>
@endif

@if (session('error_delete') == 'ok')
<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/error_delete_reg.js') }}"></script>
@endif

@if (session('update_reg') == 'ok')
<script type="text/javascript" src="{{ asset('vendor/mystylesjs/js/update_reg.js') }}"></script>
@endif
@stop