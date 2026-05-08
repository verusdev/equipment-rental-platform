<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

final readonly class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::with('parent')->get();

        return response()->json($categories);
    }
}
