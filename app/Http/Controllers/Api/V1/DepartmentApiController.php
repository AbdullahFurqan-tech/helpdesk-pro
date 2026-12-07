<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Resources\DepartmentResource;
use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class DepartmentApiController extends Controller
{
    public function index(Request $request): ResourceCollection
    {
        $departments = Department::query()
            ->withCount(['users', 'categories', 'tickets'])
            ->orderBy('name')
            ->paginate($request->integer('per_page', 25));

        return DepartmentResource::collection($departments);
    }
}
