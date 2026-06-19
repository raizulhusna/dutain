<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->contacts();

        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        if ($request->has('favorite') && $request->favorite) {
            $query->where('is_favorite', true);
        }

        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $category = $request->input('category');

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            // For bank/ewallet destination we use this field as destination label,
            // so it is plain text (not strict email format).
            'email' => in_array($category, ['bank', 'ewallet'], true)
                ? 'nullable|string|max:255'
                : 'nullable|email',
            'category' => 'sometimes|in:bank,ewallet,favorite',
        ]);

        if ($category === 'bank' && $request->user()->contacts()->where('category', 'bank')->exists()) {
            return response()->json(['message' => 'Hanya 1 akun bank yang boleh ditambahkan'], 422);
        }

        $contact = $request->user()->contacts()->create($request->all());

        return response()->json(['contact' => $contact], 201);
    }

    public function toggleFavorite(Request $request, $id)
    {
        $contact = $request->user()->contacts()->findOrFail($id);
        $contact->update(['is_favorite' => !$contact->is_favorite]);

        return response()->json(['contact' => $contact]);
    }
}
