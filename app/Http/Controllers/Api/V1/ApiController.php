<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

abstract class ApiController
{
    protected function json(mixed $data, int $status = 200): \Illuminate\Http\JsonResponse
    {
        return \Illuminate\Http\JsonResponse::create($data, $status);
    }

    protected function collection(ResourceCollection $collection): AnonymousResourceCollection
    {
        return $collection;
    }

    protected function resource(JsonResource $resource): JsonResource
    {
        return $resource;
    }
}
