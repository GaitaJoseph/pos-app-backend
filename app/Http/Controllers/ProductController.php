<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{

    public function listOfProducts()
    {
        $product = Product::select('id', 'name')
                    ->where("user_id",Auth::id())
                    ->orderBy('created_at', 'desc')
                    ->get();

        return response()->json([
                        'status' => 200,
                        'message' => 'data fetched',
                        'data' => $product,
                    ]);
    }
    public function unpaidSuppliers()
        {
            try {
                $products = Product::selectRaw('
                        supplier,
                        name,
                        purchasingPrice * quantity AS totalExpense,
                        amountPaidToSupplier,
                        (purchasingPrice * quantity) - amountPaidToSupplier AS balance
                    ')
                     ->where("user_id",Auth::id())
                    ->whereRaw('purchasingPrice * quantity > amountPaidToSupplier')
                    ->orderBy('created_at')
                    ->paginate(10);

                return response()->json([
                    'status' => 200,
                    'message' => 'data fetched',
                    'data' => $products,
                ]);

            } catch (Exception $e) {
                return response()->json([
                    'status' => 422,
                    'error' => true,
                    'message' => $e->getMessage(),
                ]);
            }
        }

    // Fetch a paginated list of products (latest first)
    public function index()
    {
        $product = Product::latest()->where("user_id",Auth::id())->paginate(10);

        return response()->json([
            'status' => 200,
            "message" => "data fetched",
            "data" => $product,
        ]);
    }

    

    // Store a new product
    public function store(Request $request)
    {
        // Validate incoming request
        $validate = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'quantity'=> 'required|integer|min:0',
            'name'=> 'required|string',
            'purchasingPrice'=> 'required|numeric|min:0',
            'sellingPrice'=> 'required|numeric|min:0',
            'size'=> 'nullable|string',
            'description'=> 'nullable|string',
            'supplier' => "nullable|string",
            'amountPaidToSupplier'=> 'required|numeric|min:0',
            'image'=> 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $imagePath = null;

        

        // Handle image upload if provided
        if ($request->hasFile('image')) {
            $imageFolder = public_path('ProductsImage');

            // Create folder if it doesn't exist
            if (!file_exists($imageFolder)) {
                mkdir($imageFolder, 0755, true);
            }

            $image = $request->file('image');
            $fileName = time() . '-' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move($imageFolder, $fileName);

            // Store path in database
            $imagePath = 'ProductsImage/' . $fileName;
        }

        // Create product record
        // Create product record
        Product::create([
            "user_id" => Auth::id(),
            'category_id' => $validate['category_id'],
            'quantity'=> $validate['quantity'],
            'name'=> $validate['name'],
            'purchasingPrice' => $validate['purchasingPrice'],
            'sellingPrice'=> $validate['sellingPrice'],
            'size'=> $validate['size'],
            'description'=> $validate['description'],
            'supplier' => $validate['supplier'],
            "amountPaidToSupplier" => $validate["amountPaidToSupplier"], 
            'image'=> $imagePath,
        ]);


        return response()->json([
            'status' => 201,
            'error' => false,
            'message' => 'Product saved successfully',
        ]);
    }

    // Update an existing product
    public function update(Request $request, $id)
    {
        // Validate request
        $validate = $request->validate([
            'category_id' => 'sometimes|exists:categories,id',
            'quantity'=> 'sometimes|integer',
            'name'=> 'sometimes|string',
            'purchasingPrice'=> 'sometimes|integer',
            'sellingPrice'=> 'sometimes|integer',
            'size'=> 'nullable|string',
            'description'=> 'nullable|string',
            'supplier' => "nullable|string",
            'amountPaidToSupplier'=> 'sometimes|integer|min:0',
            'image'=> 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        // Find product or fail
        $product = Product::where("user_id",Auth::id())->lockForUpdate()->findOrFail($id);

        // Update fields if provided
        if(isset($validate['category_id'])) $product->category_id = $validate['category_id'];
        if(isset($validate['quantity'])) $product->quantity = $validate['quantity'];
        if(isset($validate['name'])) $product->name = $validate['name'];
        if(isset($validate['purchasingPrice'])) $product->purchasingPrice = $validate['purchasingPrice'];
        if(isset($validate['sellingPrice'])) $product->sellingPrice = $validate['sellingPrice'];
        if(isset($validate['size'])) $product->size = $validate['size'];
        if(isset($validate['description'])) $product->description = $validate['description'];
        if(isset($validate['supplier'])) $product->supplier = $validate['supplier'];
        if(isset($validate['amountPaidToSupplier'])) $product->amountPaidToSupplier = $validate['amountPaidToSupplier'];

        // Handle new image upload
        if(isset($validate['image']))
        {
            if($request->hasFile('image'))
            {
                // Delete old image if exists
                if($product->image && file_exists(public_path($product->image))){
                    unlink(public_path($product->image));
                }

                // Save new image
                $folder = public_path('ProductsImage');
                if(!file_exists($folder)) {
                    mkdir($folder,0755,true);
                }
                $image = $request->file('image');
                $fileName = time() ."_" . uniqid() .".".$image->getClientOriginalExtension();
                $image->move($folder,$fileName);
                $product->image = "ProductsImage/" . $fileName;
            }
        }    

        // Save updates
        $product->update();
        
        return response()->json([
            'status' => 200,
            'error' => false,
            'message' => 'Product updated successfully',
        ]);
    }

    // Delete a product
    public function destroy($id)
    {
        // Find product or fail
        $product = Product::where("user_id",Auth::id())->lockForUpdate()->findOrFail($id);

        // Delete product image if exists
        if ($product->image && file_exists(public_path($product->image))) {
            unlink(public_path($product->image));
        }

        // Delete product row from database
        $product->delete();

        return response()->json([
            'status' => 200,
            'error' => false,
            'message' => 'Product deleted successfully',
        ]);
    }

}
