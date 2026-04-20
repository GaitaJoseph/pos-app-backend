<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CategoryController extends Controller
{
     // 🔒 Access control
    protected function checkAccess()
    {
        if (Auth::user()->role_id != 1) {
            abort(403, 'You are not allowed to perform this action');
        }
         
    }

    public function store(Request $request)
    {   
        $this->checkAccess();

        $data = $request->validate([
            'category' => 'required|string',
        ]);

        Category::create([
            'categoryName' => $data['category'],
            'user_id' => Auth::id(),
        ]);

        return response()->json([
            'status' => 201,
            'message' => "category saved"
        ],201);
    }

    public function index()
    {
        $data = Category::with('user')->latest()->where("user_id",Auth::id())->get();

        return response()->json([
            'status' => 200,
            'message' => "categories fetched",
            'data' => $data,
        ]);
    }

     public function show($id)
    {
          $data = Category::where('id', $id)
                        ->where('user_id', Auth::id())
                        ->firstOrFail();

        return response()->json([
            'status' => 200,
            'message' => "categories fetched",
            'data' => $data,
        ]);
    }


    public function update(Request $request, $id)
    {
            $this->checkAccess();
            $data = $request->validate([
                'category' => 'required|string',
            ]);

            $category = Category::findOrFail($id);

            if ($category->user_id !== Auth::id()) {
            abort(403, 'Unauthorized');
            }

            $category->update([
                'categoryName' => $data['category'],
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'status' => 200,
                'message' => "category updated"
            ]);
        
    }


    public function destroy($id)
    {   
        $this->checkAccess();
        $category = Category::findOrFail($id);

        if ($category->user_id !== Auth::id()) {
            abort(403, 'Unauthorized');
        }

        $category->delete();

        return response()->json([
            'status' => 200,
            'message' => "category deleted"
        ]);
    }


    
}
