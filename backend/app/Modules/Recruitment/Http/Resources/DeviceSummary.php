<?php

namespace App\Modules\Recruitment\Http\Resources;

use App\Modules\Identity\Models\Device;

/** Description courte de l'appareil choisi pour une candidature. */
final class DeviceSummary
{
    /** @return array<string, string|null> */
    public static function from(Device $device): array
    {
        return [
            'kind' => $device->kind,
            'model' => $device->model,
            'os_name' => $device->os_name,
            'os_version' => $device->os_version,
            'browser' => $device->browser,
        ];
    }
}
