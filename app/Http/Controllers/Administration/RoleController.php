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
    /** Role bawaan: dipakai langsung oleh kode aplikasi, jadi tidak boleh dihapus atau diganti namanya. */
    private const PROTECTED = ['superadmin', 'admin', 'teacher', 'student'];

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));

        $roles = Role::withCount('permissions')
            ->when($request->input('search'), function ($query, $search) {
                $query->where('name', 'LIKE', "%{$search}%");
            })
            // Role superadmin disembunyikan dari admin biasa
            ->when(! $this->isSuperadmin(), fn ($q) => $q->where('name', '!=', 'superadmin'))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('pages.administration.role.index', compact('roles'));
    }

    public function create()
    {
        $groupedPermissions = $this->getGroupedPermissions();

        return view('pages.administration.role.create', compact('groupedPermissions'));
    }

    public function store(RoleStoreRequest $request)
    {
        $validated = $request->validated();

        $role = Role::create(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);

        toastr()->success('Role berhasil ditambahkan!');

        return redirect()->route('roles.index');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        $this->authorizeRole($role);

        $groupedPermissions = $this->getGroupedPermissions();
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        return view('pages.administration.role.edit', compact('role', 'groupedPermissions', 'rolePermissions'));
    }

    public function update(RoleUpdateRequest $request, string $id)
    {
        $validated = $request->validated();
        $role = Role::findOrFail($id);
        $this->authorizeRole($role);

        // Nama role bawaan tidak boleh berubah
        if (! in_array($role->name, self::PROTECTED, true)) {
            $role->update(['name' => $validated['name']]);
        }

        $role->syncPermissions($validated['permissions'] ?? []);

        toastr()->success('Role berhasil diperbarui!');

        return redirect()->route('roles.index');
    }

    public function destroy(Request $request, string $id)
    {
        $ids = $request->filled('ids') ? (array) $request->input('ids') : [$id];

        $roles = Role::withCount('users')->whereIn('id', $ids)->get();

        $builtIn = $roles->filter(fn (Role $role) => in_array($role->name, self::PROTECTED, true));
        $inUse = $roles->filter(fn (Role $role) => ! $builtIn->contains($role) && $role->users_count > 0);
        $deletable = $roles->reject(fn (Role $role) => $builtIn->contains($role) || $inUse->contains($role));

        foreach ($deletable as $role) {
            $role->delete();
        }

        if ($deletable->isNotEmpty()) {
            toastr()->success($deletable->count().' role berhasil dihapus!');
        }
        if ($builtIn->isNotEmpty()) {
            toastr()->error('Role bawaan tidak bisa dihapus.');
        }
        if ($inUse->isNotEmpty()) {
            toastr()->error($inUse->count().' role masih dipakai pengguna. Pindahkan penggunanya ke role lain dulu.');
        }

        return back();
    }

    private function isSuperadmin(): bool
    {
        return (bool) auth()->user()?->hasRole('superadmin');
    }

    /** Hanya superadmin yang boleh mengubah role superadmin. */
    private function authorizeRole(Role $role): void
    {
        abort_if(
            $role->name === 'superadmin' && ! $this->isSuperadmin(),
            403,
            'Hanya superadmin yang boleh mengubah role superadmin.'
        );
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
