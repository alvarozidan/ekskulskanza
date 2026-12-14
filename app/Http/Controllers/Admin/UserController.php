<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Extracurricular;
use App\Models\User;
use App\Services\UserService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private UserService $service)
    {
    }

    public function index(Request $request): View
    {
        // tryFrom() mengabaikan nilai filter yang bukan role/status valid.
        $role = Role::tryFrom((string) $request->input('role'));
        $status = StatusAkun::tryFrom((string) $request->input('status'));
        $kataKunci = trim((string) $request->input('q'));

        $users = User::query()
            ->with(['extracurricular', 'ekskulDibina'])   // cegah N+1 di tabel
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $query->where(function ($w) use ($kataKunci) {
                    $w->where('nama', 'like', "%{$kataKunci}%")
                      ->orWhere('username', 'like', "%{$kataKunci}%");
                });
            })
            ->when($role, fn ($query) => $query->where('role', $role->value))
            ->when($status, fn ($query) => $query->where('status_akun', $status->value))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'kataKunci' => $kataKunci,
            'filterRole' => $role?->value,
            'filterStatus' => $status?->value,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', ['ekskulOptions' => $this->ekskulOptions()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(Request $request, User $user): View
    {
        return view('admin.users.edit', [
            'pengguna' => $user,
            'ekskulOptions' => $this->ekskulOptions(),
            'editDiriSendiri' => $user->is($request->user()),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->service->update($user, $request->validated(), $actor);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    /** @return array<int, string> */
    private function ekskulOptions(): array
    {
        return Extracurricular::orderBy('nama_ekskul')->get()
            ->mapWithKeys(fn ($e) => [$e->id => "{$e->kode_ekskul} - {$e->nama_ekskul}"])
            ->all();
    }
}
