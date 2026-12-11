<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    /**
     * Page size from ?per_page, clamped so a client cannot ask for the whole
     * table in one request.
     */
    protected function perPage(Request $request, int $default = 25, int $max = 100): int
    {
        $perPage = $request->integer('per_page', $default);

        return max(1, min($max, $perPage > 0 ? $perPage : $default));
    }
}
