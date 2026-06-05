<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Http\Controllers\Controller;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function indexChangePassword(Request $request)
    {
        return Inertia::render('Setting/Change_Password', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Change Password",
                    'active'  => true
                ]
            ),
            '__postUpdate' => 'setting.changepassword.update',
        ]);
    }

    public function ChangePassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required',
        ]);

        $user = User::where('email', auth()->user()->email)
            ->update(['password' => Hash::make($request->password)]);

        //event activity log
        $logMessage = "password has been changed";
        $subjectLog = auth()->user()->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity('employee_log', $logMessage, $subjectLog, $properties));

        return Redirect::route('dashboard')->with('success', 'Your password has been changed!');
    }
}
