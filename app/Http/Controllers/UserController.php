<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->input('q'), function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%");
                });
            })
            // Filter status: ?status=active atau ?status=inactive, kosong = semua
            ->when($request->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $this->saveUser(new User(), $data);

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        // Master tidak boleh menurunkan peran atau menonaktifkan akunnya sendiri
        if ($user->id === $request->user()->id) {
            if ($data['role'] !== 'master') {
                return back()->withInput()
                    ->with('error', 'Anda tidak bisa menurunkan peran akun Anda sendiri.');
            }

            if (! $data['is_active']) {
                return back()->withInput()
                    ->with('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
            }
        }

        $this->saveUser($user, $data);

        return redirect()->route('users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }

        // Pengguna yang sudah mencatat transaksi tidak boleh dihapus, sarankan menonaktifkan
        if ($this->hasTransactions($user)) {
            return back()->with('error', 'Pengguna tidak bisa dihapus karena sudah punya transaksi. Nonaktifkan saja supaya tidak bisa login.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    // Nonaktifkan atau aktifkan lagi. Pengguna nonaktif tidak bisa login.
    public function toggleActive(Request $request, User $user)
    {
        // Mengaktifkan selalu boleh, tapi master tidak boleh menonaktifkan akunnya sendiri
        if ($user->is_active && $user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Pengguna {$user->name} berhasil {$status}.");
    }

    private function hasTransactions(User $user): bool
    {
        return Purchase::where('user_id', $user->id)->exists()
            || Sale::where('user_id', $user->id)->exists()
            || StockAdjustment::where('user_id', $user->id)->exists()
            || StockOpname::where('user_id', $user->id)->orWhere('finalized_by', $user->id)->exists()
            || StockMovement::where('user_id', $user->id)->exists();
    }

    // Kolom diisi satu per satu, jadi tidak bergantung pada $fillable di model User
    private function saveUser(User $user, array $data): void
    {
        $user->name      = $data['name'];
        $user->username  = $data['username'];
        $user->email     = $data['email'] ?? null;
        $user->role      = $data['role'];
        $user->is_active = $data['is_active'];

        // Password hanya diubah kalau diisi
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();
    }

    // Aturan validasi dipakai bersama oleh store() dan update()
    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            // Username dipakai untuk login: huruf saja (besar atau kecil), tanpa angka, spasi, atau simbol
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-zA-Z]+$/', Rule::unique('users', 'username')->ignore($user?->id)],
            'email'    => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role'     => 'required|in:master,admin',
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
        ], [
            'username.regex'    => 'Username hanya boleh berisi huruf, tanpa angka, spasi, atau simbol.',
            'username.unique'   => 'Username sudah dipakai pengguna lain.',
            'email.unique'      => 'Email sudah dipakai pengguna lain.',
            'role.required'     => 'Pilih peran pengguna.',
            'role.in'           => 'Peran tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min'      => 'Password minimal 8 karakter.',
        ], [
            'name'     => 'nama',
            'username' => 'username',
            'email'    => 'email',
            'role'     => 'peran',
            'password' => 'password',
        ]);

        // Checkbox yang tidak dicentang tidak terkirim, jadi dibaca sebagai false
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
