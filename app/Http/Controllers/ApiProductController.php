<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

/** 商品只读接口 */
class ApiProductController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);

        $products = Product::query()
            ->when($request->input('q'), fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->orderBy('id')
            ->paginate($perPage);

        return response()->json([
            'data' => $products->items(),
            'meta' => ['total' => $products->total(), 'per_page' => $perPage],
        ]);
    }
}
