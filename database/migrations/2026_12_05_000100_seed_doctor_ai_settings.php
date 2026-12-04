<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Setting;

return new class extends Migration
{
    public function up(): void
    {
        $defaults = config('doctor_ai.defaults');
        if (! is_array($defaults) || $defaults === []) {
            $cfg = require base_path('config/doctor_ai.php');
            $defaults = $cfg['defaults'];
        }

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => (string) $value, 'group' => 'doctor_ai']);
        }
    }

    public function down(): void
    {
        Setting::where('group', 'doctor_ai')->delete();
    }
};
