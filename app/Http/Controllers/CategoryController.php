<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CategoryController extends Controller
{
    public function store(Request $request)
    {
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
