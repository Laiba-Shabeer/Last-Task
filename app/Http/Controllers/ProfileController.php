<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return response()->json($request->user());
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        // allow name/bio/portfolio_url/preferences update
        $user->fill($data)->save();

        return response()->json([
            'message' => 'Profile updated.',
            'user' => $user,
        ]);
    }
}
