<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use PhpParser\Node\Expr\FuncCall;

class SupplierController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }


    public function index(Request $request)
    {
        if ($request->ajax()) {

            $supplier = Supplier::latest()->get();

            return response()->json([
                'data' => $supplier
            ]);
        }

        return view('supplier.index');
    }

    public function store(Request $request): JsonResponse{
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|string|max:150',
            'phone' => 'required|string|max:100',
            'address' => 'string|max:255'
        ]);

        $supplier = Supplier::create($validated);

        return response()->json([
            'message' => 'supplier create success',
            'data' => $supplier
        ]);
    }

    public function show(Supplier $supplier){
        return response()->json($supplier);
    }

    public function update(Request $request, Supplier $supplier){
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|string|max:150',
            'phone' => 'required|string|max:100',
            'address' => 'string|max:255'
        ]);

        $supplier->update($validated);

        return response()->json([
            'message' => "Supplier Update success",
            'data' => $supplier,
        ]);

    }


    public function destroy(Supplier $supplier){
        $supplier->delete();

        return response()->json([
            'message' => 'Supplier Delete Success .',
        ]);
    }


}
