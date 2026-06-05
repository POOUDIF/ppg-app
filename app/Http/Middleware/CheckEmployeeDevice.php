<?php

namespace App\Http\Middleware;

use App\Models\EmployeeDevice;
use Closure;
use Illuminate\Support\Facades\Redirect;

class CheckEmployeeDevice
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $devices = EmployeeDevice::where('id_employee', auth()->user()->id_employee)->where('is_used', true)->get();
        $check = $devices->contains(function ($device) use ($request) {
            return $device->fingerprint_id == $request->input('visitorId');
            // $dbfingerprintId = explode('.', $device->fingerprint_id);
            // $clientfingerprintId = explode('.', $request->input('visitorId'));

            // if ($dbfingerprintId[0] == $clientfingerprintId[0]) {
            //     if (!isset($dbfingerprintId[1])) {
            //         // update device
            //         $device->fingerprint_id = $request->input('visitorId');
            //         $device->save();
            //     }
            //     return true;
            // } else {
            //     return (isset($dbfingerprintId[1]) && $dbfingerprintId[1] == $clientfingerprintId[1]);
            // }
        });
        if (!$check) {
            return response()->json(['error' => "Device {$request->input('visitorId')} not registered. Contact adminstrator to register your device."], 200);
        }
        return $next($request);
    }
}
