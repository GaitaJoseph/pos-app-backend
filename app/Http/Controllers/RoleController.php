<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Support\Facades\Auth;

// use Illuminate\Http\Request;

class RoleController extends Controller
{

    
   //fetching all the roles available from our seeder
   public function index(){

        if (Auth::user()->role_id != 1) {
        return response()->json([
            'status' => 403,
            'message' => 'Unauthorized',
            'error' => true,
        ], 403);
    }
    
    $data = Role::all();

    return response()->json([
        'data' => $data
    ]);
   }
}
