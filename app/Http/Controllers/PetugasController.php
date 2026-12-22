<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PetugasController extends Controller
{
    public function index(Request $request)
    {
        $q      = trim((string) $request->input('q'));
        $status = $request->input('status');

        $petugas = $this->queryPetugas()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, ['Aktif', 'Tidak Aktif'], true), fn ($query) => $query->where('status', $status))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.petugas.index', compact('petugas', 'q', 'status'));
    }

    public function create()
    {
        return view('admin.petugas.create');
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $user = User::create([
            'nama'     => $data['nama'],
            'email'    => $data['email'],
            'password' => $data['password'],
            'status'   => $data['status'],
            'role_id'  => $this->roleId(),
        ]);

        return redirect()->route('petugas.show', $user->id)
            ->with('success', 'Petugas "' . $user->nama . '" berhasil ditambahkan.');
    }

    public function show($id)
    {
        $petugas = $this->cari($id);

        $totalTransaksi = DB::table('peminjamans')->where('petugas_id', $petugas->id)->whereNull('deleted_at')->count();

        return view('admin.petugas.show', compact('petugas', 'totalTransaksi'));
    }

    public function edit($id)
    {
        $petugas = $this->cari($id);

        return view('admin.petugas.edit', compact('petugas'));
    }

    public function update(Request $request, $id)
    {
        $petugas = $this->cari($id);

        $data = $this->validasi($request, $petugas);

        // Cegah akun yang sedang dipakai menonaktifkan dirinya sendiri
        if ($petugas->id === auth()->id() && $data['status'] !== 'Aktif') {
            return back()->withInput()->withErrors(['status' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.']);
        }

        $petugas->nama = $data['nama'];
        $petugas->email = $data['email'];
        $petugas->status = $data['status'];
        if (! empty($data['password'])) {
            $petugas->password = $data['password'];
        }
        $petugas->save();

        return redirect()->route('petugas.show', $petugas->id)
            ->with('success', 'Data petugas berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $petugas = $this->cari($id);

        if ($petugas->id === auth()->id()) {
            return redirect()->route('petugas.show', $petugas->id)
                ->with('error', 'Anda tidak bisa menghapus akun yang sedang Anda pakai.');
        }

        // Riwayat transaksi tetap utuh karena akun hanya di-soft delete
        $petugas->delete();

        return redirect()->route('petugas.index')
            ->with('success', 'Petugas "' . $petugas->nama . '" berhasil dihapus.');
    }

    private function roleId(): int
    {
        $roleId = Role::where('role', 'Petugas')->value('id');
        abort_if(! $roleId, 500, 'Role "Petugas" belum ada. Jalankan: php artisan db:seed --class=RoleSeeder');

        return (int) $roleId;
    }

    private function queryPetugas()
    {
        return User::where('role_id', $this->roleId());
    }

    /** Hanya akun ber-role Petugas yang bisa dibuka lewat halaman ini. */
    private function cari($id): User
    {
        return $this->queryPetugas()->findOrFail($id);
    }

    private function validasi(Request $request, ?User $user = null): array
    {
        $isEdit = $user !== null;

        return $request->validate([
            'nama'     => ['required', 'string', 'max:255'],
            // Email unik di level database (termasuk akun yang sudah dihapus)
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$isEdit ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required_with:password'],
            'status'   => ['required', Rule::in(['Aktif', 'Tidak Aktif'])],
        ], [
            'nama.required'      => 'Nama wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email sudah dipakai.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password_confirmation.required_with' => 'Konfirmasi password wajib diisi.',
        ]);
    }
}