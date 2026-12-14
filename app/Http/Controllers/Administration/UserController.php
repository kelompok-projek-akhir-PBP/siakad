<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Concerns\DeletesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\User\UserStoreRequest;
use App\Http\Requests\Administration\User\UserUpdateRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    use DeletesRecords;

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));

        $users = User::with(['roles', 'student', 'teacher'])
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%");
                });
            })
            // Akun superadmin disembunyikan dari admin biasa
            ->when(! $this->isSuperadmin(), fn ($q) => $q->whereDoesntHave('roles', fn ($r) => $r->where('name', 'superadmin')))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('pages.administration.user.index', compact('users'));
    }

    public function create()
    {
        $roles = $this->assignableRoles();

        return view('pages.administration.user.create', compact('roles'));
    }

    public function store(UserStoreRequest $request)
    {
        $validated = $request->validated();

        $avatarPath = null;
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = uniqid('user_').'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads/avatars/users'), $filename);
            $avatarPath = 'uploads/avatars/users/'.$filename;
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'avatar' => $avatarPath,
        ]);
        $user->assignRole($validated['role']);

        toastr()->success('Berhasil menambahkan pengguna baru');

        return redirect()->route('users.index');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $user = User::with(['roles', 'student', 'teacher'])->findOrFail($id);
        $this->authorizeTarget($user);

        if ($redirect = $this->redirectIfPerson($user)) {
            return $redirect;
        }

        $roles = $this->assignableRoles();

        return view('pages.administration.user.edit', compact('user', 'roles'));
    }

    public function update(UserUpdateRequest $request, string $id)
    {
        $validated = $request->validated();
        $user = User::findOrFail($id);
        $this->authorizeTarget($user);

        if ($redirect = $this->redirectIfPerson($user)) {
            return $redirect;
        }

        $avatarPath = $user->avatar;
        if ($request->hasFile('avatar')) {
            if ($avatarPath && File::exists(public_path($avatarPath))) {
                File::delete(public_path($avatarPath));
            }

            $file = $request->file('avatar');
            $filename = uniqid('user_').'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads/avatars/users'), $filename);
            $avatarPath = 'uploads/avatars/users/'.$filename;
        }

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'avatar' => $avatarPath,
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $user->update($updateData);
        $user->syncRoles([$validated['role']]);

        toastr()->success('Berhasil memperbarui data pengguna');

        return redirect()->route('users.index');
    }

    public function destroy(Request $request, string $id)
    {
        $ids = $request->filled('ids') ? (array) $request->input('ids') : [$id];

        $users = User::with('roles')->whereIn('id', $ids)->get();

        // Pengaman: akun sendiri dan akun superadmin (bagi admin biasa) tidak boleh dihapus
        $own = $users->filter(fn (User $user) => $user->id === auth()->id());
        $protected = $users->filter(fn (User $user) => $user->id !== auth()->id()
            && $user->hasRole('superadmin') && ! $this->isSuperadmin());

        if ($own->isNotEmpty()) {
            toastr()->error('Kamu tidak bisa menghapus akunmu sendiri.');
        }
        if ($protected->isNotEmpty()) {
            toastr()->error('Akun superadmin hanya bisa dihapus oleh superadmin.');
        }

        $users = $users->reject(fn (User $user) => $own->contains($user) || $protected->contains($user));

        [$deleted, $blocked] = $this->deleteEach($users, function (User $user) {
            $avatar = $user->avatar;
            $user->delete();

            if ($avatar && File::exists(public_path($avatar))) {
                File::delete(public_path($avatar));
            }
        });

        $this->flashDeleteResult($deleted, $blocked, 'pengguna', 'Akun siswa atau guru dihapus lewat menu Siswa/Guru, dan akun yang sudah punya riwayat tidak bisa dihapus.');

        return back();
    }

    private function isSuperadmin(): bool
    {
        return (bool) auth()->user()?->hasRole('superadmin');
    }

    /** Role yang boleh dipilih di form: tanpa siswa/guru, dan tanpa superadmin bagi admin biasa. */
    private function assignableRoles(): Collection
    {
        return Role::whereNotIn('name', ['student', 'teacher'])
            ->when(! $this->isSuperadmin(), fn ($q) => $q->where('name', '!=', 'superadmin'))
            ->orderBy('name')
            ->get();
    }

    /** Admin biasa tidak boleh menyentuh akun superadmin. */
    private function authorizeTarget(User $target): void
    {
        abort_if(
            $target->hasRole('superadmin') && ! $this->isSuperadmin(),
            403,
            'Hanya superadmin yang boleh mengelola akun superadmin.'
        );
    }

    /** Akun siswa/guru diedit lewat menu masing-masing agar data profilnya ikut konsisten. */
    private function redirectIfPerson(User $user)
    {
        if ($user->hasAnyRole(['student', 'teacher'])) {
            toastr()->info('Akun siswa atau guru diubah lewat menu Siswa atau Guru.');

            return redirect()->route('users.index');
        }

        return null;
    }
}
