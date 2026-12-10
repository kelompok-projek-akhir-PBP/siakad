<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\RoleStoreRequest;
use App\Http\Requests\Role\RoleUpdateRequest;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));

        $roles = Role::withCount('permissions')
            ->when($request->input('search'), function ($query, $search) {
                $query->where('name', 'LIKE', "%{$search}%");
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('pages.administration.role.index', compact('roles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $groupedPermissions = $this->getGroupedPermissions();

        return view('pages.administration.role.create', compact('groupedPermissions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RoleStoreRequest $request)
    {
        $validated = $request->validated();

        $role = Role::create(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);

        toastr()->success('Role berhasil ditambahkan!');

        return redirect()->route('roles.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        $groupedPermissions = $this->getGroupedPermissions();
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        return view('pages.administration.role.edit', compact('role', 'groupedPermissions', 'rolePermissions'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RoleUpdateRequest $request, string $id)
    {
        $validated = $request->validated();
        $role = Role::findOrFail($id);

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);

        toastr()->success('Role berhasil diperbarui!');

        return redirect()->route('roles.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        $protected = ['superadmin', 'admin', 'teacher', 'student'];
        if ($request->filled('ids')) {
            $ids = (array) $request->input('ids');
            $count = Role::whereIn('id', $ids)->whereNotIn('name', $protected)->delete();
            toastr()->success($count.' role berhasil dihapus!');
            return back();
        }

        $role = Role::findOrFail($id);
        if (in_array($role->name, $protected, true)) {
            toastr()->error('Role bawaan tidak bisa dihapus.');
            return back();
        }
        $role->delete();
        toastr()->success('Role berhasil dihapus!');

        return back();
    }

    /**
     * Group permissions by module.resource prefix (e.g. master-data.student).
     */
    private function getGroupedPermissions()
    {
        return Permission::orderBy('name')->get()->groupBy(function ($permission) {
            $parts = explode('.', $permission->name);
            if (count($parts) >= 2) {
                return $parts[0].'.'.$parts[1];
            }

            return 'other';
        });
    }
}
