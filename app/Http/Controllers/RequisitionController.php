<?php

namespace App\Http\Controllers;
use Session;
use App\Models\Authorization;
use App\Models\Requisition;
use App\Models\Coin;

use App\Models\Cobro;
use App\Models\Factures;
use App\Models\CreditNote;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\CustomerShippingAddress;
use App\Models\CustomerContact;
use App\Models\Item;
use App\Models\Seller;
use App\Models\TempInternalOrder;
use App\Models\TempItem;
use App\Models\vinternal_orders;
use App\Models\order_contacts;
use App\Models\comissions;
use App\Models\temp_comissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Models\payments;
use App\Models\historical_payments;
use App\Models\signatures;
use App\Models\User;
use Illuminate\Support\Facades\Hash; 
use Illuminate\Support\Facades\Auth;

class RequisitionController extends Controller
{

    public function getTitle($type){
        switch($type){
            case 'reqNormal':
            return 'REQUISICION NORMAL';
            break;
            case 'reqGF':
            return 'REQUISICION GASTOS FIJOS';
            break;
            case 'ordenNormal':
            return 'ORDEN DE COMPRA NORMAL';
            break;
            case 'ordenGF':
            return 'ORDEN DE COMPRA GASTOS FIJOS';
            break;
            }
    }

    public function index($type)
    {
        //$InternalOrders = vinternal_orders::all();
        $Requisitions = DB::table('customers')
            ->join('requisitions', 'requisitions.customer_id', '=', 'customers.id')
            ->select('requisitions.*','customers.customer','customers.clave', )
            ->where('type',$type)
            ->orderBy('requisitions.invoice', 'DESC')
            ->get();
        $title=$this->getTitle($type);
        return view('requisitions.index', compact('Requisitions','type','title'));
    }


    public function index_orden(){
         //$InternalOrders = vinternal_orders::all();
        $Requisitions = DB::table('customers')
            ->join('requisitions', 'requisitions.customer_id', '=', 'customers.id')
            ->select('requisitions.*','customers.customer','customers.clave')
            ->where('type','internal')
            ->orderBy('requisitions.invoice', 'DESC')
            ->get();
            
        $type='internal';
        $title="ORDEN DE COMPRA INTERNA";
        return view('requisitions.index', compact('Requisitions','type','title'));

    }

    public function files($id)
    {
        $requisition = Requisition::findOrFail($id);
        $files = [];

        foreach (Requisition::FILE_FIELDS as $field) {
            $path = $requisition->{$field};

            if ($path) {
                $files[] = [
                    'field' => $field,
                    'name' => basename($path),
                    'path' => $path,
                    'exists' => Storage::disk('public')->exists($path),
                ];
            }
        }

        return view('requisitions.files', compact('requisition', 'files'));
    }

    public function deleteFile(Request $request, $id, $field)
    {
        $requisition = Requisition::findOrFail($id);

        if (!in_array($field, Requisition::FILE_FIELDS, true)) {
            abort(404);
        }

        $path = $requisition->{$field};

        if (!$path) {
            return redirect()->route('requisition.files', $requisition->id)
                ->with('delete_file', 'Este archivo ya no está adjunto a la requisición.');
        }

        Storage::disk('public')->delete($path);
        $requisition->{$field} = null;
        $requisition->save();

        return redirect()->route('requisition.files', $requisition->id)
            ->with('delete_file', 'El archivo fue eliminado correctamente.');
    }

    public function create($type)
    {
        $Customers = Customer::all()->sortBy('clave');
        $contactos=CustomerContact::all();
        $title='ORDEN DE COMPRA INTERNA';
        if($type=='requisition'){
             $title='REQUISICIÓN DE COMPRA';
        }
        return view('requisitions.create', compact(
            'Customers',
            'contactos','type','title'
        ));
    }

    public function capture(Request $request)
    {
        
        $rules = [
            'invoice' => 'unique:internal_orders,invoice',
             'noha'=>  'unique:internal_orders,noha'];

        $Fecha = date('Y-m-d');
        $TempInternalOrders = TempInternalOrder::where('customer_id', $request->customer_id)->where('date', $Fecha)->get();
        if(count($TempInternalOrders)>0)
        {
            $TempInternalOrders = TempInternalOrder::where('customer_id', $request->customer_id)->where('date', $Fecha)->first();
        }
        else
        {
            $TempInternalOrder = new TempInternalOrder();
            $TempInternalOrder->date = $Fecha;
            $TempInternalOrder->customer_id = $request->customer_id;
            $TempInternalOrder->invoice = $request->invoice;
            $TempInternalOrder->noha = $request->noha;
            $TempInternalOrder->type = $request->type;
            $TempInternalOrder->save();
            if($request->contacto){
                //dd($request->contacto);
                  for($i=0; $i < count($request->contacto); $i++){
                      $registro=new order_contacts();
                      $registro->temp_order_id=$TempInternalOrder->id;
                      $registro->contact_id=$request->contacto[$i];
                      $registro->save();
                  }}
            $TempInternalOrders = TempInternalOrder::orderBy('id', 'DESC')->first();
        }
        
        $Customers = Customer::where('id', $request->customer_id)->first();
        $CustomerShippingAddresses = CustomerShippingAddress::where('customer_id', $Customers->id)->get();
        $Users = User::role('REQUISITOR')->get();
        $Coins = Coin::all();
        $Sellers = Seller::all();
        $hoy = now();

        $title=$this->getTitle($request->type);
        
        return view('requisitions.capture_order', compact(
            'title',
            'TempInternalOrders',
            'Customers',
            'CustomerShippingAddresses',
            'Coins',
            'Sellers','Users',
            'hoy',
        ));
    }
   
    




   
    public function shipment(Request $request)

    {   
        $rules = [
            'customer_id' => 'required',
            'temp_internal_order_id' => 'required',
            'date_delivery' => 'required',
            'coin_id' => 'required',
            'payment_conditions'=> 'required',
            // 'seller_id' => 'required',
            // 'comision' => 'required',
        ];
    
        $messages = [
            'customer_id.required' => 'Los datos del Cliente son necesarios',
            'temp_internal_order_id.required' => 'Existe un error en el pedido',
            'date_delivery.required' => 'La feha de entrega es necesaria',
            'instalation_date.required' => 'La fecha de Instalación es necesaria',
            'coin_id.required' => 'El tipo de Moneda es necesario',
            'payment_conditions.required' => 'Las condiciones de pago son necesarios',
        ];
        
        $request->validate($rules, $messages);
        
        $TempInternalOrders = TempInternalOrder::where('id', $request->temp_internal_order_id)->first();
    
        $TempInternalOrders->date_delivery = $request->date_delivery;
        $TempInternalOrders->reg_date = $request->reg_date;        
        $TempInternalOrders->coin_id = $request->coin_id;
        $TempInternalOrders->payment_conditions = $request->payment_conditions;
        
        $TempInternalOrders->dgi=$request->dgi * 0.01;
        $TempInternalOrders->otra=$request->otra * 0.01;
        $TempInternalOrders->ieps=$request->ieps * 0.01;
        $TempInternalOrders->isr=$request->isr * 0.01;
        $TempInternalOrders->descuento=$request->descuento * 0.01;
        $TempInternalOrders->oc=$request->oc;
        $TempInternalOrders->ncotizacion=$request->ncotizacion;
        $TempInternalOrders->ncontrato=$request->ncontrato;
        
        $TempInternalOrders->requisitor=$request->requisitor;
        $TempInternalOrders->pi=$request->pi;
        $TempInternalOrders->comprador=$request->comprador;
        $TempInternalOrders->capturo=$request->capturo;
        
        $TempInternalOrders->tasa = $request->tasa*0.01;
        $TempInternalOrders->save();
        $TempInternalOrders = TempInternalOrder::where('id', $request->temp_internal_order_id)->first();
        $Customers = Customer::where('id', $TempInternalOrders->customer_id)->first();
        $CustomerShippingAddresses = CustomerShippingAddress::where('customer_id', $TempInternalOrders->customer_id)->get();
        //verificar que el vendedor principal no tenga comisiones
        
        $TempInternalOrders->seller_id = $request->seller_id;
        $TempInternalOrders->comision=$request->comision2 * 0.01;
        $TempInternalOrders->save();
        //dd($request->comision2,$TempInternalOrders->comision);
        $CustomerAddress = CustomerShippingAddress::where('customer_id', $TempInternalOrders->customer_id)->first();
       
        if(!$CustomerAddress){
            
            $CustomerShippingAddres = new CustomerShippingAddress();
            $CustomerShippingAddres->customer_id = $Customers->id;
            $CustomerShippingAddres->customer_shipping_alias = "DOMICILIO FISCAL";
            $CustomerShippingAddres->customer_shipping_state = $Customers->customer_state;
            $CustomerShippingAddres->customer_shipping_city = $Customers->customer_city;
            $CustomerShippingAddres->customer_shipping_suburb = $Customers->customer_suburb;
            $CustomerShippingAddres->customer_shipping_street = $Customers->customer_street;
            $CustomerShippingAddres->customer_shipping_outdoor = $Customers->customer_outdoor;
            $CustomerShippingAddres->customer_shipping_indoor = $Customers->customer_indoor;
            $CustomerShippingAddres->customer_shipping_zip_code = $Customers->customer_zip_code;
            $CustomerShippingAddres->save();   
        }
        $CustomerShippingAddresses = CustomerShippingAddress::where('customer_id', $Customers->id)->get();
        
        
        $contactos=CustomerContact::where('customer_id',$Customers->id)->get();
        TempItem::truncate();
         $title='ORDEN DE COMPRA INTERNA';
        if($TempInternalOrders->type=='requisition'){
             $title='REQUISICIÓN DE COMPRA';
        }
        return view('requisitions.capture_order_shippment_addresses', compact(
            'TempInternalOrders',
            'Customers',
            'CustomerShippingAddresses',
            'contactos','title'
           
        ));
    }

    public function partida(Request $request)
    {
        $request->validate([
            'files' => 'sometimes|array|max:5',
            'files.*' => 'file',
        ]);

        $TempInternalOrders = TempInternalOrder::findOrFail($request->temp_internal_order_id);
        $uploadSessionKey = 'requisition_files.' . $TempInternalOrders->id;
        $uploadedFiles = (array) $request->file('files', []);
        $stagedFilePaths = [];

        foreach ($uploadedFiles as $file) {
            $path = $file->store('requisitions/' . $TempInternalOrders->id, 'public');

            if (!$path) {
                Storage::disk('public')->delete($stagedFilePaths);
                throw new \RuntimeException('No se pudo guardar uno de los archivos adjuntos.');
            }

            $stagedFilePaths[] = $path;
        }

        if ($stagedFilePaths) {
            $previousFilePaths = session()->get($uploadSessionKey, []);
            session()->put($uploadSessionKey, $stagedFilePaths);
            Storage::disk('public')->delete($previousFilePaths);
        }

        if($request->shipment == 'Sí'){
            $CustomerShippingAddresses = CustomerShippingAddress::where('id', $request->shipping_address)->first();
        }else{
            $CustomerShippingAddresses = CustomerShippingAddress::where('customer_id', $request->customer_id)->first();
        }

        $TempInternalOrders->shipment = $request->shipment;
        $TempInternalOrders->customer_shipping_address_id = $CustomerShippingAddresses->id;
        $TempInternalOrders->save();
        

        $Customers = Customer::where('id', $request->customer_id)->first();
        $TempItems = TempItem::where('temp_internal_order_id', $TempInternalOrders->id)->get();

        if(count($TempItems) > 0){
            $Subtotal = TempItem::where('temp_internal_order_id', $TempInternalOrders->id)->sum('import');
            $TempItems = TempItem::orderBy('item', 'DESC')->where('temp_internal_order_id', $TempInternalOrders->id)->first();
            $ITEM = $TempItems->item;
        }else{
            $Subtotal = '0';
            // $ITEM = '';
        }

        $Iva = $Subtotal * 0.16;
        $Total = $Subtotal + $Iva;
        $cat=" ";
        $desc=" ";
        $obs=" ";
        $title='ORDEN DE COMPRA INTERNA';
        if($TempInternalOrders->type=='requisition'){
             $title='REQUISICIÓN DE COMPRA';
        }
        return view('requisitions.capture_order_items', compact(
            'TempInternalOrders',
            'Customers',
            'CustomerShippingAddresses',
            'TempItems',
            'Subtotal',
            'Iva',
            'Total',
            'cat','desc','obs','title'
            // 'ITEM',
        ));
        
    }

public function recalcular_total($id){
    $InternalOrder=Requisition::find($id);
    $Items=Item::where('internal_order_id',$id)->get();
    
    $InternalOrder->subtotal=$Items->sum('import');
    $InternalOrder->save();
    $sub_con_descuento=$InternalOrder->subtotal*(1-$InternalOrder->descuento);
    $iva=$sub_con_descuento*0.16;
    $ret=0;
    foreach ($Items as $item) {
        $ret+=((($item->retencion_iva ?? 0) + ($item->retencion_isr ?? 0) + ($item->other_retentions ?? 0)) / 100) * $item->import;
    }
    $InternalOrder->total=$sub_con_descuento + $iva + $ret;
    $InternalOrder->save();
}
    
    public function store(Request $request)
    {
        $Year=now()->format('Y');
        
        $Id = $request->temp_internal_order_id;
        $TempInternalOrders = TempInternalOrder::find($Id);
        $stagedFilesSessionKey = 'requisition_files.' . $TempInternalOrders->id;
        $stagedFilePaths = session()->get($stagedFilesSessionKey, []);

        foreach ($stagedFilePaths as $path) {
            if (!Storage::disk('public')->exists($path)) {
                throw ValidationException::withMessages([
                    'files' => 'Uno de los archivos adjuntos ya no está disponible. Vuelve a cargar los archivos.',
                ]);
            }
        }

        $noha=Requisition::whereYear('created_at', $Year)->where('type', $TempInternalOrders->type)->count()+1;
        $TempInternalOrders->subtotal = $request->subtotal;
        $TempInternalOrders->iva = $request->iva;
        $TempInternalOrders->observations = $request->observations;
        //variable para calcular la retencion del iva
        $ret=0;
        $TempInternalOrders->status = 'CAPTURADO';
        if($TempInternalOrders->noha ==0 ){
            $TempInternalOrders->noha=$noha;
        }
        
        $TempInternalOrders->save();
        $Authorizations = Authorization::where('id', '<>', 1)->orderBy('clearance_level', 'ASC')->get();
        
        $InternalOrders = Requisition::orderBy('id', 'DESC')->where('type', $TempInternalOrders->type)->first();
        $Invoice = '100';
        if($InternalOrders){
            $Invoice = $InternalOrders->invoice + 1;
        }
        
           
            $I=Requisition::find($TempInternalOrders->id);
            if($I){
                Requisition::destroy($TempInternalOrders->id);
            }
            $InternalOrders = new Requisition();
            $InternalOrders->id = $TempInternalOrders->id;
            if($TempInternalOrders->invoice != 0){
                $InternalOrders->invoice = $TempInternalOrders->invoice;
            }else{
                $InternalOrders->invoice=$Invoice;
            }
            $InternalOrders->date = $TempInternalOrders->date;
            $InternalOrders->customer_id = $TempInternalOrders->customer_id;
            $InternalOrders->seller_id = 1;
            $InternalOrders->comision = $TempInternalOrders->comision;
            $InternalOrders->date_delivery = $TempInternalOrders->date_delivery;
            $InternalOrders->reg_date = $TempInternalOrders->reg_date;
            $InternalOrders->shipment = $TempInternalOrders->shipment;
            $InternalOrders->customer_shipping_address_id = $TempInternalOrders->customer_shipping_address_id;
            $InternalOrders->coin_id = $TempInternalOrders->coin_id;
            $InternalOrders->subtotal = $TempInternalOrders->subtotal;
            $InternalOrders->iva = $TempInternalOrders->iva;
            $InternalOrders->total = $TempInternalOrders->total;
            $InternalOrders->payment_conditions = $TempInternalOrders->payment_conditions;
            $InternalOrders->observations = $TempInternalOrders->observations;
            $InternalOrders->status = $TempInternalOrders->status;
            $InternalOrders->oc = $TempInternalOrders->oc;
            $InternalOrders->ncontrato = $TempInternalOrders->ncontrato;
            $InternalOrders->dgi = $TempInternalOrders->dgi;
            $InternalOrders->otra = $TempInternalOrders->otra;
            $InternalOrders->ieps = $TempInternalOrders->ieps;
            $InternalOrders->isr = $TempInternalOrders->isr;
            $InternalOrders->tasa = $TempInternalOrders->tasa;
            
            $InternalOrders->type = $TempInternalOrders->type;

            $InternalOrders->requisitor=$TempInternalOrders->requisitor;
            $InternalOrders->pi=$TempInternalOrders->pi;
            $InternalOrders->comprador=$TempInternalOrders->comprador;
            $InternalOrders->capturo=$TempInternalOrders->capturo;
        

            $InternalOrders->ncotizacion = $TempInternalOrders->ncotizacion;
            $InternalOrders->noha = $TempInternalOrders->noha;
            $InternalOrders->descuento = $TempInternalOrders->descuento;
            $InternalOrders->authorization_id = 1;
            $InternalOrders->category = $request->category;
            $InternalOrders->description = $request->description;

            foreach (Requisition::FILE_FIELDS as $index => $field) {
                if (isset($stagedFilePaths[$index])) {
                    $InternalOrders->{$field} = $stagedFilePaths[$index];
                }
            }

            $InternalOrders->save();
            $contactos=order_contacts::where('temp_order_id',$TempInternalOrders->id)->get();
            foreach($contactos as $c){
                $c->order_id=$InternalOrders->id;
                $c->save();
            }
            $Signature=new signatures();
            $Signature->order_id = $InternalOrders->id;
            $Signature->auth_id = 2;
            $Signature->save();
            if($InternalOrders->subtotal >= 500000){
                    $Signature=new signatures();
                    //$Signature->order_id = $InternalOrders->id;
                    //$Signature->auth_id = 5;
                    //$Signature->save(); 
                    $Signature->order_id = $InternalOrders->id;
                    $Signature->auth_id = 3;
                    $Signature->save(); 
                    $Signature=new signatures();
                    $Signature->order_id = $InternalOrders->id;
                    $Signature->auth_id = 4;
                    $Signature->save(); 
                 }
            if($InternalOrders->subtotal >= 5000000){
                    $Signature=new signatures();
                    $Signature->order_id = $InternalOrders->id;
                    $Signature->auth_id = 6;
                    $Signature->save(); 
                 }

            $TempItems = TempItem::where('temp_internal_order_id', $TempInternalOrders->id)->get();
            $t=0;
            foreach($TempItems as $row){
                $Items = new Item();
                $Items->internal_order_id = $row->temp_internal_order_id;
                $Items->item = $row->item;
                $Items->amount = $row->amount;
                $Items->unit = $row->unit;
                $Items->family = $row->family;
                
                $Items->subfamilia = $row->subfamilia;
                $Items->categoria = $row->categoria;
                $Items->products = $row->products;
                $Items->code = $row->code;
                $Items->racks = $row->racks;
                $Items->fab = $row->fab;
                $Items->sku = $row->sku;
                $Items->description = $row->description;
                $Items->unit_price = $row->unit_price;
                $Items->import = $row->import;
                $Items->producto = $row->producto;
                $Items->iva = $row->iva ?? 0;
                $Items->ieps = $row->ieps ?? 0;
                $Items->isr = $row->isr ?? 0;
                $Items->retencion_iva = $row->retencion_iva ?? 0;
                $Items->retencion_isr = $row->retencion_isr ?? 0;
                $Items->other_retentions = $row->other_retentions ?? 0;
                $Items->retencion = (float) (($row->retencion_iva ?? 0) + ($row->retencion_isr ?? 0) + ($row->other_retentions ?? 0));
                $Items->save();
                $t=$t+$Items->import;
                if($Items->categoria=='Servicios'){
                    $ret=$ret+$Items->amount*0.04;
                }
            }
            
            $TempItems = TempItem::where('temp_internal_order_id', $TempInternalOrders->id)->get();
            foreach($TempItems as $rs){
                TempItem::destroy($rs->id);
            }
            $tcomisiones=temp_comissions::where('temp_order_id',$TempInternalOrders->id)->get();
            foreach($tcomisiones as $tc){
                $comision=new comissions();
                $comision->order_id=$InternalOrders->id;
                $comision->percentage=$tc->percentage;
                $comision->description=$tc->description;
                $comision->dgi=0;

                $comision->seller_id=$tc->seller_id;
                $comision->save();
                temp_comissions::destroy($tc->id);
            }
            TempInternalOrder::destroy($TempInternalOrders->id);
            
            $factor_aumento= +$TempInternalOrders->ieps+$TempInternalOrders->isr+$TempInternalOrders->tasa+0.16;
            $InternalOrders->total=$t*($factor_aumento-$InternalOrders->descuento)+$ret +$t;
            
            
            $InternalOrders->save();
            $this->recalcular_total($InternalOrders->id);
            session()->forget($stagedFilesSessionKey);
            // return pay_contitions con internal order id
            // $InternalOrders->id
            //return redirect()->route('internal_orders.index')->with('create_reg', 'ok');
            return $this->payment($InternalOrders->id);

             
    }

    public function edit_order($id){
        $this->recalcular_total($id);
        $CompanyProfiles = CompanyProfile::first();
        //$comp=$CompanyProfiles->id;
        $InternalOrders = InternalOrder::find($id);
        
        $Customers = Customer::all();
        $Sellers = Seller::all();
        $CustomerShippingAddresses = CustomerShippingAddress::find($InternalOrders->customer_shipping_address_id);
        $Coins = Coin::all();
        // $TempOrder=TempInternalOrder::find($InternalOrders->id);
        // if($TempOrder){
        // TempInternalOrder::destroy($InternalOrders->id) ;}
        // $TempOrder= new TempInternalOrder();
        // $TempOrder->id=$InternalOrders->id;
        // $TempOrder->date=$InternalOrders->date;
        // $TempOrder->customer_id=$InternalOrders->customer_id;
        // // $TempOrder->date=$InternalOrders->date;
        // // $TempOrder->date=$InternalOrders->date;
        
        // $TempOrder->save();
        $Items = Item::where('internal_order_id', $id)->get();
        $Comisiones=DB::table('comissions')
        ->join('sellers', 'sellers.id', '=', 'comissions.seller_id')
        ->where('order_id',$InternalOrders->id)
        ->select('comissions.*','sellers.seller_name','sellers.iniciales')
        ->get();
        $hoy=now();
        return view('internal_orders.edit_order', compact(
                'CompanyProfiles',
                'InternalOrders',
                'Customers',
                'Sellers',
                'CustomerShippingAddresses',
                'Coins',
                'Items',
                'hoy',
                'Comisiones'
        ));
    }

    public function show($id)
    {
        $CompanyProfiles = CompanyProfile::first();
        $comp=$CompanyProfiles->id;
        $InternalOrders = Requisition::find($id);
        $title='ORDEN DE COMPRA INTERNA';
        if($InternalOrders->type=='requisition'){
             $title='REQUISICIÓN DE COMPRA';
        }
        $Customers = Customer::find($InternalOrders->customer_id);
        $Contacts =DB::table('order_contacts')
        ->join('customer_contacts', 'customer_contacts.id', '=', 'order_contacts.contact_id')
        ->where('order_contacts.order_id', $id)
        ->select('customer_contacts.*')
        ->get();
        $Sellers = Seller::find($InternalOrders->seller_id);
        $CustomerShippingAddresses = CustomerShippingAddress::find($InternalOrders->customer_shipping_address_id);
        $Coins = Coin::find($InternalOrders->coin_id);
        $Items = Item::where('internal_order_id', $id)->get();
        $requiredSignatures = DB::table('authorizations')
        ->join('signatures', 'authorizations.id', '=', 'signatures.auth_id')
        ->where('signatures.order_id', $id)
        ->select('signatures.*','authorizations.job')
        ->get();
        $Subtotal = $InternalOrders->subtotal;
        $payments=payments::where('order_id',$InternalOrders->id)->get();
        $Authorizations = Authorization::where('id', '<>', 1)->orderBy('clearance_level', 'ASC')->get();
        
        $ASellers = Seller::all();
        $Comisiones=DB::table('comissions')
     ->join('sellers', 'sellers.id', '=', 'comissions.seller_id')
     ->where('order_id',$InternalOrders->id)
     ->select('comissions.*','sellers.seller_name','sellers.iniciales')
     ->get();
     $ret=0;
    foreach ($Items as $item) {
        $ret+=((($item->retencion_iva ?? 0) + ($item->retencion_isr ?? 0) + ($item->other_retentions ?? 0)) / 100) * $item->import;
    }
     
        return view('requisitions.show_test', compact(
            'CompanyProfiles',
            'InternalOrders',
            'Customers',
            'Sellers',
            'CustomerShippingAddresses',
            'Coins',
            'Items',
            'Authorizations',
            'id',
            'requiredSignatures',
            'Contacts',
            'payments',
            'ASellers',
            'Comisiones',
            'title','ret',
            
        ));
    }
    public function dgi(Request $request){
    
    $internal_order = InternalOrder::find($request->order_id);
    $internal_order ->dgi=$request->dgi *0.01;
    $internal_order->save();
    $comision=new comissions();
    $comision->seller_id=$request->seller_id;
    $comision->order_id=$internal_order->id;
    $comision->percentage=$request->dgi *0.01;
    $comision->dgi=1;
    
    $comision->description='DGI';
    $comision->save();
    return $this->show($internal_order->id);
    }

    public function firmar(Request $request){
    $signature = signatures::find($request->signature_id);
    $internal_order = InternalOrder::find($signature->order_id);
    $auth = Authorization::find($signature->auth_id);
    $stored_key = $auth ->key_code;
    $key_code =  $request->key;
    $isPasswordCorrect = Hash::check($key_code, $stored_key);
    if($isPasswordCorrect){
        $signature->status = 1;
        $signature->firma=Auth::user()->firma;
        $signature->save();
    }
    $required_signatures = signatures::where('order_id',$internal_order->id)->get();
    #$areAllSigns=0;
    $nSigns=$required_signatures->count();
    $areAllSigns=$required_signatures->where('status',1)->count();
    #foreach($required_signatures as $r){
    #    if($r->status == 1){
    #        $areAllSigns+=1;)
    #    }
    #}
    if($areAllSigns ==$nSigns){
    $internal_order->status = 'autorizado';}
    $internal_order->save();
//hay que retornar el id de la orden, no del pago
        return $this->show($internal_order->id);
        //return view('internal_orders.test',compact('signature','internal_order','key_code','isPasswordCorrect','stored_key'));
    }
//recibe el id de la orden
    public function payment($id)
    {
        $CompanyProfiles = CompanyProfile::first();
        $InternalOrders = Requisition::find($id);
        $date=$InternalOrders->date_delivery;
        $Customers = Customer::find($InternalOrders->customer_id);
        $Sellers = Seller::find($InternalOrders->seller_id);
        $CustomerShippingAddresses = CustomerShippingAddress::find($InternalOrders->customer_shipping_address_id);
        $Coins = Coin::find($InternalOrders->coin_id);
        $Items = Item::where('internal_order_id', $id)->get();
        $aux_count=0;
        $Subtotal = $InternalOrders->subtotal;
        $npagos=(int)$InternalOrders->payment_conditions;
        $Authorizations = Authorization::where('id', '<>', 1)->orderBy('clearance_level', 'ASC')->get();
        
        $actualized = " ";
        return view('requisitions.payment', compact(
            'CompanyProfiles',
            'InternalOrders',
            'Customers',
            'Sellers',
            'CustomerShippingAddresses',
            'Coins',
            'Items',
            'Authorizations',
            'Subtotal',
            'id',
            'actualized',
            'aux_count',
            'npagos',
            'date',
        ));

    }
public function payment_complement($id)
    {
        $CompanyProfiles = CompanyProfile::first();
        $InternalOrders = Requisition::find($id);
        $date = $InternalOrders->date_delivery;
        $Customers = Customer::find($InternalOrders->customer_id);
        $Sellers = Seller::find($InternalOrders->seller_id);
        $CustomerShippingAddresses = CustomerShippingAddress::find($InternalOrders->customer_shipping_address_id);
        $Coins = Coin::find($InternalOrders->coin_id);
        $Items = Item::where('internal_order_id', $id)->get();
        $Payments = payments::where('order_id', $id)->orderBy('id', 'ASC')->get();
        $aux_count = 0;
        $Subtotal = $InternalOrders->subtotal;
        $npagos = $Payments->count() ?: (int) $InternalOrders->payment_conditions;
        $Authorizations = Authorization::where('id', '<>', 1)->orderBy('clearance_level', 'ASC')->get();
        
        $actualized = " ";
        return view('requisitions.payment_complement', compact(
            'CompanyProfiles',
            'InternalOrders',
            'Customers',
            'Sellers',
            'CustomerShippingAddresses',
            'Coins',
            'Items',
            'Authorizations',
            'Subtotal',
            'id',
            'actualized',
            'aux_count',
            'npagos',
            'date',
            'Payments'
        ));

    }

    public function store_payment_complement(Request $request, $id)
    {
        $InternalOrders = Requisition::find($id);
        if (!$InternalOrders) {
            abort(404);
        }

        $request->validate([
            'order_id' => 'required|integer|exists:requisitions,id',
            'rowcount' => 'required|integer|min:1',
            'payment_id' => 'required|array',
            'payment_id.*' => 'required|integer|exists:payments,id',
            'forma_pago' => 'required|array',
            'forma_pago.*' => 'required|string',
            'no_cuenta' => 'required|array',
            'no_cuenta.*' => 'required|string',
            'hora_recibido' => 'required|array',
            'hora_recibido.*' => 'required',
            'condiciones' => 'required|array',
            'condiciones.*' => 'required|string',
        ]);

        foreach ($request->input('payment_id', []) as $rowIndex => $paymentId) {
            $payment = payments::where('order_id', $InternalOrders->id)
                ->where('id', $paymentId)
                ->first();

            if (!$payment) {
                continue;
            }

            $payment->forma_pago = $request->input("forma_pago.{$rowIndex}");
            $payment->no_cuenta = $request->input("no_cuenta.{$rowIndex}");
            $payment->hora_recibido = $request->input("hora_recibido.{$rowIndex}");
            $payment->condiciones = $request->input("condiciones.{$rowIndex}");
            $payment->save();
        }

        return redirect('requisition/'.$InternalOrders->id)
            ->with('success', 'Información del complemento de pago guardada correctamente.');
    }

    public function payment_edit($id)
    {
        
        $CompanyProfiles = CompanyProfile::first();
        $InternalOrders = InternalOrder::find($id);
        $payments = payments::where('order_id', $id)->get();
        $pagados = $payments->where('status','pagado');
        $no_pagados =$payments->where('status','por cobrar');
        $pe=$no_pagados->sum('percentage');
        $npagos=$payments->count();
        $npagados=$pagados->count();
        $Customers = Customer::find($InternalOrders->customer_id);
        $Sellers = Seller::find($InternalOrders->seller_id);
        $CustomerShippingAddresses = CustomerShippingAddress::find($InternalOrders->customer_shipping_address_id);
        $Coins = Coin::find($InternalOrders->coin_id);
        $Items = Item::where('internal_order_id', $id)->get();
        $numpagos=(int)$InternalOrders->payment_conditions;
        $Subtotal = $InternalOrders->subtotal;
        $Total = $InternalOrders->total;
        $Authorizations = Authorization::where('id', '<>', 1)->orderBy('clearance_level', 'ASC')->get();
        $aux_count=1;
        $actualized = " ";
        return view('internal_orders.edit_pay', compact(
            'CompanyProfiles',
            'InternalOrders',
            'Customers',
            'Sellers',
            'CustomerShippingAddresses',
            'Coins',
            'Items',
            'Authorizations',
            'Subtotal',
            'Total',
            'id',
            'actualized',
            'payments',
            'pagados',
            'no_pagados',
            'pe',
            'npagos',
            'npagados',
            'aux_count',
            'numpagos'
        ));

    }
    
    //cambiar a que en ves de request traireciba solo el id
    public function pay_conditions(Request $request)
    {
        $CompanyProfiles = CompanyProfile::first();
        $InternalOrders = Requisition::find($request->order_id);
        $Customers = Customer::find($request->customerID);
        $Sellers = Seller::find($request->sellerID);
        $CustomerShippingAddresses = CustomerShippingAddress::find($request->customerAdressID);
        $Coins = Coin::find($request->coinID);
        $Items = Item::where('internal_order_id', $request->order_id)->get();
        $actualized='';
        $Subtotal = $request->subtotal;
        $nRows = $request->rowcount;
        $payments = payments::where('order_id', $request->order_id)->delete();
        $hpayments = historical_payments::where('order_id', $request->order_id)->delete();
        
        for($i=1; $i < $nRows+1; $i++) {
             
            $this_payment= new payments(); 
            $hpayment= new historical_payments(); 
            $this_payment->order_id = $request->order_id;
            $this_payment->concept = $request->get('concepto')[$i];
            $this_payment->percentage = $request->get('porcentaje')[$i];
            $this_payment->amount = $InternalOrders->total*$this_payment->percentage*0.01;
            $this_payment->date = $request->get('date')[$i];
            //$this_payment->nota = $request->get('nota')[$i];
            $this_payment->save();
            
            $hpayment->order_id = $request->order_id;
            $hpayment->concept = $request->get('concepto')[$i];
            $hpayment->percentage = $request->get('porcentaje')[$i];
            $hpayment->amount = (float)$InternalOrders->total*(float)$this_payment->percentage*0.01;
            $hpayment->date = $request->get('date')[$i];
            //$hpayment->nota = $request->get('nota')[$i];
            $hpayment->save();
        }
        $Authorizations = Authorization::where('id', '<>', 1)->orderBy('clearance_level', 'ASC')->get();

        #ahora hay que traer de la base de datos lo que se acaba de guardar
        $payments = payments::where('order_id', $request->order_id)->get();
        $abonos = payments ::where('status','pagado')->where('order_id', $request->order_id)->get();
        $hpayments = historical_payments::where('order_id', $request->order_id)->get();
        
        $diferencia=100-$payments->sum('percentage');

        
            $ultimo=$payments->last();
            $ultimo->percentage=$ultimo->percentage+$diferencia;
            $ultimo->amount=$InternalOrders->total*$ultimo->percentage*0.01;
            $ultimo->save();
            $ultimo=$hpayments->last();
            $ultimo->percentage=$ultimo->percentage+$diferencia;
            $ultimo->amount=$InternalOrders->total*$ultimo->percentage*0.01;
            $ultimo->save();
        
        
        //return view('internal_orders.store_payment', compact(
            //'CompanyProfiles','InternalOrders','Customers','Sellers','CustomerShippingAddresses','Coins',
            //'Items','Authorizations','Subtotal','actualized','nRows','payments',
            //'hpayments','abonos',));
            // return redirect('requisition/'.$InternalOrders->id);
            return redirect()->route('requisition.payment_complement',$InternalOrders->id);
    }

    public function pay_redefine(Request $request)
    {
        $CompanyProfiles = CompanyProfile::first();
        $InternalOrders = InternalOrder::find($request->order_id);
        $Customers = Customer::find($request->customerID);
        $Sellers = Seller::find($request->sellerID);
        $CustomerShippingAddresses = CustomerShippingAddress::find($request->customerAdressID);
        $Coins = Coin::find($request->coinID);
        $Items = Item::where('internal_order_id', $request->order_id)->get();
        $correcto=''; 
        $Subtotal = $request->subtotal;
        $nRows = $request->rowcount;
        $actualized='';
        $old_payments = payments::where('order_id', $request->order_id)
        ->where('status','por cobrar')
        ->delete();
        for($i=$request->pagados; $i < $nRows; $i++) {
             
            $this_payment= new payments(); 
            $this_payment->order_id = $request->order_id;
            $this_payment->concept = $request->get('CONCEPTO')[$i];
            $this_payment->percentage = (float)$request->get('porcentaje')[$i];
            $this_payment->amount = (float)$Subtotal*(float)$this_payment->percentage*0.0116;
            $this_payment->dates = $request->get('date')[$i];
          //$this_payment->nota = $request->get('nota')[$i];
            $this_payment->save();
        }
        $Authorizations = Authorization::where('id', '<>', 1)->orderBy('clearance_level', 'ASC')->get();

        #ahora hay que traer de la base de datos lo que se acaba de guardar
        $payments = payments::where('order_id', $request->order_id)->get();
        $hpayments = historical_payments::where('order_id', $request->order_id)->get();
        $abonos = payments ::where('status','pagado')->where('order_id', $request->order_id)->get();
        
        
        return view('internal_orders.store_payment', compact(
            'CompanyProfiles',
            'InternalOrders',
            'Customers',
            'Sellers',
            'CustomerShippingAddresses',
            'Coins',
            'Items',
            'Authorizations',
            'Subtotal',
            'actualized',
            'nRows',
            'payments',
            'hpayments',
            'abonos',
        ));
    }

    public function pagos(Request $request){
        $id = $request->order_id;
        //$InternalOrders = InternalOrder::find($id);
        $payments = payments::where('order_id', $id)->get();
        $hpayments = historical_payments::where('order_id', $id)->get();
        $npagos = $payments->count();


        if($npagos > 0){// si no hay pagos, crear pagos
            $CompanyProfiles = CompanyProfile::first();
        $InternalOrders = InternalOrder::find($id);
        $Customers = Customer::find($InternalOrders->customer_id);
        $Sellers = Seller::find(1);
        $CustomerShippingAddresses = CustomerShippingAddress::find($InternalOrders->customerAdress_id);
        $Coins = Coin::find($InternalOrders->coin_id);
        $Items = Item::where('internal_order_id', $id)->get();
        $actualized='';
        $Subtotal = $InternalOrders->subtotal;
        $abonos = payments ::where('status','pagado')->where('order_id', $id)->get();
            return view('internal_orders.store_payment', compact(
                'CompanyProfiles',
                'InternalOrders',
                'Customers',
                'Sellers',
                'CustomerShippingAddresses',
                'Coins',
                'Items',
                
                'Subtotal',
                'actualized',
                'payments',
                'hpayments',
                'abonos',
            ));
            
        }else{
            return $this->payment($id);

        }
    // si hay pagos mostrar el iva uwu
    //mostrar saldo del cliente en la parte de clientes
    }
   

    public function destroy($id)
    {
     $partidas=Item::where('internal_order_id',$id);
     $partidas->delete();
     
     $pagos=payments::where('order_id',$id);
     $pagos->delete();
     
     $hpagos=historical_payments::where('order_id',$id);
     $hpagos->delete();
     

     $firmas=signatures::where('order_id',$id);
     $firmas->delete();

     $Cobros=Cobro::where('order_id',$id)->get();
     foreach($Cobros as $c){
        (new CobrosController)->destroy($c->id);
     }
     
     $Facturas=Factures::where('order_id',$id)->get();
     foreach($Facturas as $f){
        (new FactureController)->destroy($f->id);
     }
     $Notas=CreditNote::where('order_id',$id)->get();
     foreach($Notas as $n){
        (new NotasCreditoController)->destroy($n->id);
     }
     $orden=Requisition::find($id);
     $orden->delete();

     

     return $this->index();
    }
    public function redefine(Request $request)
    {
        $id=$request->internal_order_id;
        $InternalOrders = InternalOrder::find($id);
        $pagos=payments::where('order_id',$id)->delete();
        $signatures=signatures::where('order_id',$id)->delete();
        //reasignarle Todo
        $InternalOrders->customer_id=$request->customer_id;
        $InternalOrders->coin_id=$request->coin_id;
        $InternalOrders->seller_id=$request->seller_id;
        $InternalOrders->reg_date=$request->reg_date;
        $InternalOrders->date_delivery=$request->date_delivery;
        $InternalOrders->instalation_date=$request->instalation_date;
        $InternalOrders->payment_conditions=$request->payment_conditions;
        
        $InternalOrders->dgi=$request->dgi* 0.01;
        $InternalOrders->comision=$request->comision* 0.01;
        $InternalOrders->otra=$request->otra* 0.01;
        
        $InternalOrders->description=$request->description;
        $InternalOrders->observations=$request->observations;
        $InternalOrders->category=$request->category;

        $InternalOrders->descuento=$request->descuento* 0.01;
        
        $InternalOrders->tasa=$request->tasa* 0.01;
        $InternalOrders->status="CAPTURADO";
        $Items = Item::where('internal_order_id', $InternalOrders->id)->get();
            if(count($Items) > 0){
                    $Subtotal = Item::where('internal_order_id', $InternalOrders->id)->sum('import');
                }else{
                    $Subtotal = '0';
                }
        
                $Iva = $Subtotal * 0.16;
                $Total = $Subtotal + $Iva;
        $InternalOrders->subtotal = $Subtotal;
        $InternalOrders->iva = $Iva;
        $InternalOrders->total = $Total;
        $InternalOrders->save();
        $Signature=new signatures();
            $Signature->order_id = $InternalOrders->id;
            $Signature->auth_id = 2;
            $Signature->save();
            if($InternalOrders->subtotal >= 500000){
                    $Signature=new signatures();
                    //$Signature->order_id = $InternalOrders->id;
                    //$Signature->auth_id = 5;
                    //$Signature->save(); 
                    $Signature->order_id = $InternalOrders->id;
                    $Signature->auth_id = 3;
                    $Signature->save(); 
                    $Signature=new signatures();
                    $Signature->order_id = $InternalOrders->id;
                    $Signature->auth_id = 4;
                    $Signature->save(); 
                 }
            if($InternalOrders->subtotal >= 5000000){
                    $Signature=new signatures();
                    $Signature->order_id = $InternalOrders->id;
                    $Signature->auth_id = 6;
                    $Signature->save(); 
                 }
             
        
        $this->recalcular_total($id);         
        return $this->payment($id);
    }

    public function edit_temp_comissions($id){
        $Comission=temp_comissions::find($id);
        $TempInternalOrders = TempInternalOrder::find($Comission->temp_order_id);
        $Sellers = Seller::all();
        return view('internal_orders.edit_comission', compact(
            'Comission',
            'TempInternalOrders',
            'Sellers',
        ));
    }
    public function update_temp_comissions($id,Request $request){
        $TempInternalOrders = TempInternalOrder::find($request->temp_order_id);
        $Comission=temp_comissions::find($id);
        $Comission->seller_id=$request->seller_id;
        $Comission->percentage=$request->comision*0.01;
        $Comission->description=$request->description;
        $Comission->save();
        return $this->capture_comissions($TempInternalOrders->id,' ');
    }
    public function delete_temp_comissions($id){
        $Comission=temp_comissions::find($id);
        $TempInternalOrders = TempInternalOrder::find($Comission->temp_order_id);
        temp_comissions::destroy($id);
        return $this->capture_comissions($TempInternalOrders->id,' ');
    }
    
    public function edit_comissions($id){
        $Comission=comissions::find($id);
        $InternalOrders = InternalOrder::find($Comission->order_id);
        $Sellers = Seller::all();
        return view('internal_orders.edit_comission_real', compact(
            'Comission',
            'InternalOrders',
            'Sellers',
        ));
    }
    public function update_comissions($id,Request $request){
        $InternalOrders = InternalOrder::find($request->order_id);
        $Comission=comissions::find($id);
        $Comission->seller_id=$request->seller_id;
        $Comission->percentage=$request->comision*0.01;
        $Comission->description=$request->description;
        $Comission->save();
        return redirect('internal_orders/edit/'.$InternalOrders->id);
    }
    public function delete_comissions($id){
        $Comission=comissions::find($id);
        $InternalOrders = InternalOrder::find($Comission->order_id);
        comissions::destroy($id);
        return redirect('internal_orders/edit/'.$InternalOrders->id);
    }
    public function exterminio(){
        comissions::truncate();
        signatures::truncate();
        historical_payments::truncate();
        payments::truncate();
        Item::truncate();
        TempItem::truncate();
        //TempInternalOrder::truncate();
        
        InternalOrder::truncate();
        return $this->index();
    }
}


