<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search', '')->toString());
        $users = User::query()
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users', compact('users', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(UserRole::class)],
            'username' => ['required', 'string', 'max:100', 'unique:user,username'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $created = User::create([
            ...$validated,
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::record('create', 'user', $created->id, "Menambahkan user baru: {$created->nama} ({$created->username})");

        return back()->with('status', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(UserRole::class)],
            'username' => ['required', 'string', 'max:100', Rule::unique('user', 'username')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [
            'nama' => $validated['nama'],
            'jabatan' => $validated['jabatan'] ?? null,
            'status' => $validated['status'],
            'username' => $validated['username'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        AuditLog::record('update', 'user', $user->id, "Memperbarui data user: {$user->nama} ({$user->username})");

        return back()->with('status', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Tidak dapat menghapus akun Anda sendiri.');
        }

        $deletedId = $user->id;
        $detail = "Menghapus user: {$user->nama} ({$user->username})";
        $user->delete();

        AuditLog::record('delete', 'user', $deletedId, $detail);

        return back()->with('status', 'Pengguna berhasil dihapus.');
    }
}
