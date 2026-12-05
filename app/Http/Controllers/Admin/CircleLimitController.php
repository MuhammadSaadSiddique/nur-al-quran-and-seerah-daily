<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CircleLimit;
use Illuminate\Http\Request;

class CircleLimitController extends Controller
{
    public function edit()
    {
        $limits = CircleLimit::query()->firstOrCreate([], [
            'max_owned' => 5,
            'friends_cap' => 20,
            'class_cap' => 40,
            'family_child_cap' => 8,
            'family_guardian_cap' => 4,
        ]);

        return view('admin.circle-limits.edit', compact('limits'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'max_owned' => 'required|integer|min:1|max:100',
            'friends_cap' => 'required|integer|min:2|max:500',
            'class_cap' => 'required|integer|min:2|max:500',
            'family_child_cap' => 'required|integer|min:1|max:100',
            'family_guardian_cap' => 'required|integer|min:1|max:50',
        ]);

        $limits = CircleLimit::query()->firstOrFail();
        $limits->update($data);

        return back()->with('success', 'Circle limits saved.');
    }
}
