<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display the brands page or return JSON list for Ajax requests.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $brands = Brand::latest()->get();

            return response()->json([
                'data' => $brands,
            ]);
        }

        return view('brands.index');
    }

    /**
     * Store a newly created brand via Ajax.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateBrand($request);
        $brand = Brand::create($validated);

        return response()->json([
            'message' => 'Brand created successfully.',
            'brand' => $brand,
        ], 201);
    }

    /**
     * Return a single brand record as JSON for editing.
     */
    public function show(Brand $brand): JsonResponse
    {
        return response()->json($brand);
    }

    /**
     * Update an existing brand via Ajax.
     */
    public function update(Request $request, Brand $brand): JsonResponse
    {
        $validated = $this->validateBrand($request, $brand->id);
        $brand->update($validated);

        return response()->json([
            'message' => 'Brand updated successfully.',
            'brand' => $brand,
        ]);
    }

    /**
     * Delete a brand via Ajax.
     */
    public function destroy(Brand $brand): JsonResponse
    {
        $brand->delete();

        return response()->json([
            'message' => 'Brand deleted successfully.',
        ]);
    }

    /**
     * Validate brand payload for both store and update actions.
     */
    private function validateBrand(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('brands', 'name')->ignore($ignoreId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'boolean'],
        ]);

        $validated['status'] = (bool) $validated['status'];

        return $validated;
    }
}
