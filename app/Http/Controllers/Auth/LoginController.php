<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\PushToken;
use App\Models\UserConfig;
use App\Providers\RouteServiceProvider;
use App\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        return Inertia::render('Auth/Login', [
            'meta' => [
                'title' => 'tests',
                'foo' => 'bar'
            ],
            '__forgetPassword' => 'forget-password.request'
        ]);
    }

    public function login(Request $request)
    {
        $input = $request->all();

        $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (auth()->attempt(array('email' => $input['email'], 'password' => $input['password']))) {
            $route = RouteServiceProvider::HOME;
            if (session('url.intended')) {
                return redirect()->intended($route);
            }
            return Redirect()->route($route);
        } else {
            return Redirect()->route('login')
                ->with('error', 'Wrong email or password.');
        }
    }

    public function apiLogin(Request $request)
    {
        $rules = [
            'email' => 'required|email',
            'password' => 'required',
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) return response()->json(['errors' => $validator->errors()], 422);

        $credentials = request(['email', 'password']);

        if (!$token = auth('api_mobile')->attempt($credentials)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $this->respondWithToken($token);
    }

    public function logout()
    {
        //logout user
        Auth::logout();
        // redirect to apps
        if (env('APP_ENV', 'local') === 'production') {
            return Redirect('https://apps.shf.co.id');
        }
        return Redirect()->route('login');
    }

    public function apiLogout(Request $request)
    {
        if ($request->input('pushToken')) {
            $pushToken = PushToken::where('token', $request->input('pushToken'))->first();
            $pushToken->delete();
        }
        auth('api_mobile')->logout();
        return response()->json(['message' => 'Successfully logged out']);
    }

    /**
     * Refresh a token.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        return $this->respondWithToken(auth('api_mobile')->refresh());
    }

    /**
     * Get the token array structure.
     *
     * @param  string $token
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function respondWithToken($token)
    {
        return response()->json([
            'user_config' => UserConfig::where('id_user', auth('api_mobile')->user()->id)->first(),
            'employee' => Employee::where('id', auth('api_mobile')->user()->id_employee)->with('detail')->with('title')->with(['position_now' => function ($position_now) {
                $position_now->getModel()::$withoutAppends = true;
                $position_now->with('position')->with('branch');
            }])->first(),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api_mobile')->factory()->getTTL() * 60
        ]);
    }
}
