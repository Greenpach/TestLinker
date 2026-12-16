<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Http\Requests\DeviceRequest;
use App\Modules\Identity\Http\Resources\DeviceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Les appareils sont toujours cherchés DANS ceux du membre connecté :
 * l'appareil d'un autre membre donne 404 (protection IDOR, §21).
 */
class DeviceController extends Controller
{
    public const MAX_DEVICES = 20;

    public function index(Request $request): AnonymousResourceCollection
    {
        return DeviceResource::collection($request->user()->devices()->orderBy('id')->get());
    }

    public function store(DeviceRequest $request)
    {
        if ($request->user()->devices()->count() >= self::MAX_DEVICES) {
            abort(422, __('validation.devices_limit', ['max' => self::MAX_DEVICES]));
        }

        $device = $request->user()->devices()->create($request->validated());

        return (new DeviceResource($device))->response()->setStatusCode(201);
    }

    public function update(DeviceRequest $request, int $device): DeviceResource
    {
        $model = $request->user()->devices()->findOrFail($device);
        $model->update($request->validated());

        return new DeviceResource($model);
    }

    public function destroy(Request $request, int $device): Response
    {
        $request->user()->devices()->findOrFail($device)->delete();

        return response()->noContent();
    }
}
