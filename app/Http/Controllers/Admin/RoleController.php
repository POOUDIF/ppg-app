<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $roles = Role::query()
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('level')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Role/index', [
            'roles'  => $roles,
            'search' => $request->search,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'  => 'required|string|max:100',
            'slug'  => 'required|string|max:100|unique:roles,slug',
            'level' => 'required|in:system,daerah,desa,kelompok',
        ]);

        Role::create($data);

        return back()->with('success', 'Role berhasil ditambahkan.');
    }

    public function update(Request $request, Role $role)
    {
        if ($role->is_system) {
            return back()->with('error', 'Role sistem tidak dapat diubah.');
        }

        $data = $request->validate([
            'name'  => 'required|string|max:100',
            'slug'  => "required|string|max:100|unique:roles,slug,{$role->id}",
            'level' => 'required|in:system,daerah,desa,kelompok',
        ]);

        $role->update($data);

        return back()->with('success', 'Role berhasil diperbarui.');
    }

    public function destroy(Role $role)
    {
        if ($role->is_system) {
            return back()->with('error', 'Role sistem tidak dapat dihapus.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Role tidak dapat dihapus karena masih digunakan oleh user.');
        }

        $role->delete();

        return back()->with('success', 'Role berhasil dihapus.');
    }
}
