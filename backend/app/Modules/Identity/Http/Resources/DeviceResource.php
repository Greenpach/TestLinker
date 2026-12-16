<?php

namespace App\Modules\Identity\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'model' => $this->model,
            'os_name' => $this->os_name,
            'os_version' => $this->os_version,
            'browser' => $this->browser,
        ];
    }
}
