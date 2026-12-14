<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Concerns\DeletesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\User\UserStoreRequest;
use App\Http\Requests\Administration\User\UserUpdateRequest;
use App\Models\User;
use Illuminate\Http\Request;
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
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('pages.administration.user.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::whereNotIn('name', ['student', 'teacher'])->orderBy('name')->get();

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
        $roles = Role::whereNotIn('name', ['student', 'teacher'])->orderBy('name')->get();

        return view('pages.administration.user.edit', compact('user', 'roles'));
    }

    public function update(UserUpdateRequest $request, string $id)
    {
        $validated = $request->validated();
        $user = User::findOrFail($id);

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

        // Akun sendiri tidak boleh dihapus (tombolnya memang disembunyikan, ini pengaman bila request dikirim manual)
        if (in_array((string) auth()->id(), array_map('strval', $ids), true)) {
            toastr()->error('Kamu tidak bisa menghapus akunmu sendiri.');
            $ids = array_values(array_filter($ids, fn ($value) => (string) $value !== (string) auth()->id()));
        }

        [$deleted, $blocked] = $this->deleteEach(
            User::whereIn('id', $ids)->get(),
            function (User $user) {
                $avatar = $user->avatar;
                $user->delete();

                if ($avatar && File::exists(public_path($avatar))) {
                    File::delete(public_path($avatar));
                }
            }
        );

        $this->flashDeleteResult($deleted, $blocked, 'pengguna', 'Akun siswa atau guru dihapus lewat menu Siswa/Guru, dan akun yang sudah punya riwayat tidak bisa dihapus.');

        return back();
    }
}
