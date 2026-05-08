<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::withCount('equipment')
            ->with('parent')
            ->orderBy('name')
            ->get();

        return response()->json($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:categories,slug'],
            'parent_id' => ['nullable', 'uuid', 'exists:categories,id'],
        ]);

        $category = Category::create($validated);

        return response()->json($category, 201);
    }

    public function show(string $id): JsonResponse
    {
        $category = Category::with(['children', 'equipment'])->findOrFail($id);

        return response()->json($category);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', 'unique:categories,slug,' . $id],
            'parent_id' => ['nullable', 'uuid', 'exists:categories,id'],
        ]);

        $category->update($validated);

        return response()->json($category);
    }

    public function destroy(string $id): JsonResponse
    {
        $category = Category::findOrFail($id);

        $category->delete();

        return response()->json(['message' => 'Category deleted']);
    }
}
