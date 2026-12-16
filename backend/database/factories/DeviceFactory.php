<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Identity\Models\Device;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Device> */
class DeviceFactory extends Factory
{
    protected $model = Device::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'kind' => 'android',
            'model' => 'Pixel 8',
            'os_name' => 'Android',
            'os_version' => '15',
            'browser' => null,
        ];
    }
}
