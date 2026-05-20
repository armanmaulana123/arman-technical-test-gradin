<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourierRequest;
use App\Http\Requests\UpdateCourierRequest;
use App\Http\Resources\CourierResource;
use App\Models\Courier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CourierController extends Controller
{
    private const PER_PAGE_DEFAULT = 15;
    private const PER_PAGE_MAX = 100;

    /**
     * GET /api/couriers
     *
     * Query params:
     *   - search=...       case-insensitive, multi-token match against `name`
     *   - level=2,3        comma list (each must be 1..5)
     *   - sort=registered_at  override default sort (name asc)
     *   - direction=asc|desc  defaults to asc for name, desc for registered_at
     *   - per_page=15      1..100
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $levels = array_filter(explode(',', (string) $request->query('level', '')), fn ($v) => $v !== '');

        $sort = $request->query('sort') === 'registered_at' ? 'created_at' : 'name';
        $direction = strtolower((string) $request->query('direction', '')) === 'desc' ? 'desc' : 'asc';
        if ($request->query('sort') === 'registered_at' && $request->query('direction') === null) {
            $direction = 'desc';
        }

        $perPage = (int) $request->query('per_page', self::PER_PAGE_DEFAULT);
        $perPage = max(1, min(self::PER_PAGE_MAX, $perPage));

        $couriers = Courier::query()
            ->search($request->query('search'))
            ->levels($levels)
            ->orderBy($sort, $direction)
            ->orderBy('id', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        return CourierResource::collection($couriers);
    }

    /**
     * POST /api/couriers
     */
    public function store(StoreCourierRequest $request): JsonResponse
    {
        $courier = Courier::create($request->validated());

        return CourierResource::make($courier->refresh())
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * GET /api/couriers/{courier}
     */
    public function show(Courier $courier): CourierResource
    {
        return CourierResource::make($courier);
    }

    /**
     * PATCH /api/couriers/{courier}
     */
    public function update(UpdateCourierRequest $request, Courier $courier): CourierResource
    {
        $courier->update($request->validated());

        return CourierResource::make($courier->refresh());
    }

    /**
     * DELETE /api/couriers/{courier}
     */
    public function destroy(Courier $courier): Response
    {
        $courier->delete();

        return response()->noContent();
    }
}
