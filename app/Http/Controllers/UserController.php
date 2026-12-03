<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class UserController extends Controller
{
    // user dashboard
    public function Dashboard(){
        return view('user.index');
    }

    // user profile settings
    public function Profile(Request $request){
        return view('user.profile.prfile', ['user' => $request->user()]);
    }

    // user logout
    public function UserLogout(Request $request){
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return Redirect::route('login');
    }
}
