<?php

namespace App\Http\Controllers;

use App\Mail\ResetPasswordMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{

   public function passwordReset(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|exists:users,email',
            'otp' => 'required|digits:6',
            'password' => 'required|min:8'
        ]);

        $user = User::where('email', $data['email'])->first();

        $availableOtp = PasswordResetOtp::where('user_id', $user->id)
                                        ->latest()
                                        ->first();


        if (!$availableOtp) {
            return response()->json([
                'status' => 422,
                'message' => 'No OTP request found'
            ], 422);
        }

        if ($availableOtp->isExpired()) {
            $availableOtp->delete();

            return response()->json([
                'status' => 422,
                'message' => 'OTP has expired'
            ], 422);
        }

        if (!Hash::check($data['otp'], $availableOtp->otp)) {
            return response()->json([
                'status' => 422,
                'message' => 'Invalid OTP'
            ], 422);
        }

        $user->update([
            'password' => Hash::make($data['password'])
        ]);

        $availableOtp->delete();

        return response()->json([
            'status' => 200,
            'message' => 'Password changed successfully'
        ]);
    }

    //request otp via email
    public function requestOtp (Request $request){
        $data = $request->validate([
            'email' => 'required|exists:users,email'
        ]);

        $user = User::where('email',$data['email'])->first();

        $otp = rand(100000,999999);

        $existingOtp = PasswordResetOtp::where('user_id',$user->id)->delete();

        PasswordResetOtp::create([
            'user_id' => $user->id,
            'otp' => Hash::make($otp),
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        Mail::to($user->email)->send(new ResetPasswordMail($otp));

        return response()->json([
            'status' => 200,
            'message' => 'OTP sent successfully'
        ]);
    }

    // LOGIN
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required'
        ]);

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return response()->json([
            "status" => 200,
            'message' => 'Login successful',
            'user' => auth('api')->user(),
        ],200)->cookie(  
               'token',       // cookie name
                $token,        // JWT token
                60,            // expires in minutes
                null,          // path
                null,          // domain
                true,          // secure (HTTPS only)
                true           ); //http only
    }

    // REGISTER
    public function register(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'name'     => 'required|string|min:3|unique:users,name'
        ]);

        $user = User::create([
            'email'    => $data['email'],
            'name'     => $data['name'],
            'password' => Hash::make($data['password']),
        ]);

        $token = auth('api')->login($user);

        return response()->json([
            "status" => 201,
            'message' => 'Registration successful',
        ], 201)->cookie(  
               'token',       // cookie name
                $token,        // JWT token
                60,            // expires in minutes
                null,          // path
                null,          // domain
                true,          // secure (HTTPS only)
                true           ); //http only
    }

    // ME
    public function me()
    {
        return response()->json([
            'message' => 'Logged-in user fetched',
            'data' => auth('api')->user()
        ]);
    }

    // LOGOUT
    public function logout()
    {
        auth('api')->logout();

        return response()->json([
            'status' => 200,
            'message' => 'Logged out successfully'
        ],200) ->cookie('token', '', -1);
    }
}
