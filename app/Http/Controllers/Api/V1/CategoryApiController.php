<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Resources\CategoryResource;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CategoryApiController extends Controller
{
    public function index(Request $request): ResourceCollection
    {
        $categories = Category::query()
            ->with('department')
            ->withCount('tickets')
            ->when($request->integer('department'), fn ($query, $department) => $query->where('department_id', $department))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 25));

        return CategoryResource::collection($categories);
    }
}
