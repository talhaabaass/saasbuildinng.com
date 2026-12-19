<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UploadController extends Controller
{
    /** Stores an image on the public disk and returns its URL. Run `php artisan storage:link` once. */
    public function store(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096']]);

        $path = $request->file('file')->store('uploads/'.date('Y/m'), 'public');

        return response()->json(['url' => asset('storage/'.$path)], 201);
    }

    /** Same upload, in the shape the blog editor (CKEditor) expects: field "upload", errors as {error:{message}}. */
    public function editor(Request $request)
    {
        $v = Validator::make($request->all(), ['upload' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096']]);
        if ($v->fails()) {
            return response()->json(['error' => ['message' => $v->errors()->first()]], 422);
        }

        $path = $request->file('upload')->store('uploads/'.date('Y/m'), 'public');

        return response()->json(['url' => asset('storage/'.$path)], 201);
    }
}
