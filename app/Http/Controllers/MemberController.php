<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $q      = trim((string) $request->input('q'));
        $status = $request->input('status');

        $anggota = Member::query()
            ->join('users', 'users.id', '=', 'members.user_id')
            ->whereNull('users.deleted_at')
            ->select('members.*', 'users.nama', 'users.email', 'users.status')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('users.nama', 'like', "%{$q}%")
                        ->orWhere('users.email', 'like', "%{$q}%")
                        ->orWhere('members.no_kartu_member', 'like', "%{$q}%")
                        ->orWhere('members.no_telepon', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, ['Aktif', 'Tidak Aktif'], true), fn ($query) => $query->where('users.status', $status))
            ->orderBy('users.nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.anggota.index', compact('anggota', 'q', 'status'));
    }

    public function create()
    {
        return view('admin.anggota.create');
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $roleId = Role::where('role', 'Anggota')->value('id');
        abort_if(! $roleId, 500, 'Role "Anggota" belum ada. Jalankan: php artisan db:seed --class=RoleSeeder');

        $member = DB::transaction(function () use ($data, $roleId) {
            $user = User::create([
                'nama'     => $data['nama'],
                'email'    => $data['email'],
                'password' => $data['password'],
                'status'   => $data['status'],
                'role_id'  => $roleId,
            ]);

            return Member::create([
                'user_id'         => $user->id,
                'no_kartu_member' => $this->nomorKartuBaru(),
                'limit_pinjam'    => $data['limit_pinjam'],
                'jenis_kelamin'   => $data['jenis_kelamin'],
                'alamat'          => $data['alamat'],
                'no_telepon'      => $data['no_telepon'] ?? null,
            ]);
        });

        return redirect()->route('anggota.show', $member->id)
            ->with('success', 'Anggota "' . $data['nama'] . '" berhasil ditambahkan dengan nomor kartu ' . $member->no_kartu_member . '.');
    }

    public function show(Member $member)
    {
        $member->load('user');

        $riwayat = DB::table('peminjamans')
            ->where('member_id', $member->id)
            ->whereNull('deleted_at')
            ->orderByDesc('tanggal_pinjam')
            ->limit(5)
            ->get(['kode_transaksi', 'status', 'tanggal_pinjam', 'tanggal_jatuh_tempo', 'tanggal_kembali']);

        $totalPinjam = DB::table('peminjamans')->where('member_id', $member->id)->whereNull('deleted_at')->count();
        $aktifPinjam = DB::table('peminjamans')->where('member_id', $member->id)->whereNull('deleted_at')->where('status', 'Aktif')->count();

        return view('admin.anggota.show', compact('member', 'riwayat', 'totalPinjam', 'aktifPinjam'));
    }

    public function edit(Member $member)
    {
        $member->load('user');

        return view('admin.anggota.edit', compact('member'));
    }

    public function update(Request $request, Member $member)
    {
        $member->load('user');

        $data = $this->validasi($request, $member->user);

        DB::transaction(function () use ($data, $member) {
            $user = $member->user;

            $user->nama = $data['nama'];
            $user->email = $data['email'];
            $user->status = $data['status'];
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();

            $member->update([
                'limit_pinjam'  => $data['limit_pinjam'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'alamat'        => $data['alamat'],
                'no_telepon'    => $data['no_telepon'] ?? null,
            ]);
        });

        return redirect()->route('anggota.show', $member->id)
            ->with('success', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Member $member)
    {
        $member->load('user');

        $masihMeminjam = DB::table('peminjamans')
            ->where('member_id', $member->id)
            ->whereNull('deleted_at')
            ->where('status', 'Aktif')
            ->exists();

        if ($masihMeminjam) {
            return redirect()->route('anggota.show', $member->id)
                ->with('error', 'Anggota tidak bisa dihapus karena masih memiliki peminjaman aktif.');
        }

        $nama = $member->user?->nama;

        DB::transaction(function () use ($member) {
            $member->delete();
            $member->user?->delete();
        });

        return redirect()->route('anggota.index')
            ->with('success', 'Anggota "' . $nama . '" berhasil dihapus.');
    }

    /** MBR + 7 digit urut, misalnya MBR0000012 (10 karakter sesuai kolom). */
    private function nomorKartuBaru(): string
    {
        $terakhir = Member::withTrashed()->where('no_kartu_member', 'like', 'MBR%')->max('no_kartu_member');
        $nomor = $terakhir ? (int) substr($terakhir, 3) : 0;

        return 'MBR' . str_pad((string) ($nomor + 1), 7, '0', STR_PAD_LEFT);
    }

    private function validasi(Request $request, ?User $user = null): array
    {
        $isEdit = $user !== null;

        return $request->validate([
            'nama'          => ['required', 'string', 'max:255'],
            // Email unik di level database (termasuk akun yang sudah dihapus)
            'email'         => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password'      => [$isEdit ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required_with:password'],
            'status'        => ['required', Rule::in(['Aktif', 'Tidak Aktif'])],
            'limit_pinjam'  => ['required', 'integer', 'min:1', 'max:20'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'alamat'        => ['required', 'string', 'max:1000'],
            'no_telepon'    => ['nullable', 'regex:/^[0-9+\-\s]{6,15}$/'],
        ], [
            'nama.required'          => 'Nama wajib diisi.',
            'email.required'         => 'Email wajib diisi.',
            'email.email'            => 'Format email tidak valid.',
            'email.unique'           => 'Email sudah dipakai.',
            'password.required'      => 'Password wajib diisi.',
            'password.min'           => 'Password minimal 8 karakter.',
            'password.confirmed'     => 'Konfirmasi password tidak cocok.',
            'password_confirmation.required_with' => 'Konfirmasi password wajib diisi.',
            'limit_pinjam.required'  => 'Batas pinjam wajib diisi.',
            'limit_pinjam.min'       => 'Batas pinjam minimal 1 buku.',
            'limit_pinjam.max'       => 'Batas pinjam maksimal 20 buku.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'alamat.required'        => 'Alamat wajib diisi.',
            'no_telepon.regex'       => 'No. telepon hanya boleh angka, +, -, spasi (6–15 karakter).',
        ]);
    }
}