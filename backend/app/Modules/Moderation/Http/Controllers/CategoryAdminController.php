<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Category;
use App\Modules\Moderation\Models\AdminLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Catégories des applications (permission categories.manage). Une catégorie utilisée
 * par au moins une application ne peut pas être supprimée.
 */
class CategoryAdminController extends Controller
{
    public function index(): JsonResponse
    {
        $counts = Application::query()->selectRaw('category_id, count(*) as total')->groupBy('category_id')->pluck('total', 'category_id');

        return response()->json(['data' => Category::query()->orderBy('sort')->orderBy('id')->get()
            ->map(fn (Category $c) => $this->present($c, (int) ($counts[$c->id] ?? 0)))]);
    }

    public function store(Request $request): JsonResponse
    {
        $category = Category::create($this->validated($request));
        AdminLog::record($request->user(), 'category.created', $category, ['slug' => $category->slug]);

        return response()->json(['data' => $this->present($category, 0)], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $category->update($this->validated($request, $category));
        AdminLog::record($request->user(), 'category.updated', $category, ['slug' => $category->slug]);

        return response()->json(['data' => $this->present($category, Application::query()->where('category_id', $category->id)->count())]);
    }

    public function destroy(Request $request, Category $category): Response
    {
        if (Application::query()->where('category_id', $category->id)->exists()) {
            throw ValidationException::withMessages(['category' => __('validation.category_in_use')]);
        }
        AdminLog::record($request->user(), 'category.deleted', null, ['slug' => $category->slug, 'name_fr' => $category->name_fr]);
        $category->delete();

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'slug' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'name_fr' => ['required', 'string', 'max:80'],
            'name_en' => ['required', 'string', 'max:80'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]) + ['sort' => 0];
    }

    /** @return array<string, mixed> */
    private function present(Category $category, int $applications): array
    {
        return [
            'id' => $category->id,
            'slug' => $category->slug,
            'name_fr' => $category->name_fr,
            'name_en' => $category->name_en,
            'sort' => $category->sort,
            'applications' => $applications,
        ];
    }
}
