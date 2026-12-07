<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminManagementController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('kosans')->where('is_tenant', false);

        if ($request->has('search') && !empty($request->search)) {
            $search = strtolower($request->search);
            $query->where(function($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"]);
            });
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(10);
        return view('backend.dashboard.users.index', compact('users'));
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->isTenant(), 404);

        $request->validate([
            'name'        => 'required|string|max:255',
            'email'       => 'required|email|max:255|unique:users,email,' . $user->id,
            'password'    => ['nullable', Password::min(8)],
        ]);

        $data = [
            'name'  => strip_tags($request->name),
            'email' => filter_var($request->email, FILTER_SANITIZE_EMAIL),
        ];

        if (!empty($request->password)) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return back()->with('success', 'Data akun pengelola ' . $user->name . ' berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        abort_if($user->isTenant(), 404);

        if ($user->id === auth()->id()) {
            return back()->with('failed', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $userName = $user->name;
        $user->kosans()->detach();
        $user->delete();

        return back()->with('success', 'Akun admin ' . $userName . ' berhasil dihapus.');
    }
}
