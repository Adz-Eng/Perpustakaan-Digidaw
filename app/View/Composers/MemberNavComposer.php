<?php

namespace App\View\Composers;

use App\Support\Sirkulasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Menyiapkan notifikasi (lonceng) untuk navbar layout anggota. */
class MemberNavComposer
{
    public function compose(View $view): void
    {
        $notif = collect();

        $member = auth()->check()
            ? DB::table('members')->where('user_id', auth()->id())->whereNull('deleted_at')->first(['id'])
            : null;

        if ($member) {
            $hariIni = Carbon::today()->timestamp;

            $aktif = DB::table('peminjamans')
                ->where('member_id', $member->id)
                ->whereNull('deleted_at')
                ->where('status', 'Aktif')
                ->orderBy('tanggal_jatuh_tempo')
                ->get(['id', 'kode_transaksi', 'tanggal_jatuh_tempo']);

            foreach ($aktif as $p) {
                $telat = Sirkulasi::hariTerlambat($p->tanggal_jatuh_tempo);
                $sisa  = (int) round((Carbon::parse($p->tanggal_jatuh_tempo)->startOfDay()->timestamp - $hariIni) / 86400);

                if ($telat > 0) {
                    $notif->push([
                        'ikon'  => 'bi-exclamation-triangle-fill',
                        'warna' => 'danger',
                        'teks'  => "Peminjaman {$p->kode_transaksi} terlambat {$telat} hari.",
                        'url'   => route('member.peminjaman.show', $p->id),
                    ]);
                } elseif ($sisa <= 2) {
                    $notif->push([
                        'ikon'  => 'bi-alarm-fill',
                        'warna' => 'warning',
                        'teks'  => "Peminjaman {$p->kode_transaksi} jatuh tempo " . ($sisa === 0 ? 'hari ini.' : "{$sisa} hari lagi."),
                        'url'   => route('member.peminjaman.show', $p->id),
                    ]);
                }
            }

            $denda = Sirkulasi::dendaBelumLunas($member->id);
            if ($denda > 0) {
                $notif->push([
                    'ikon'  => 'bi-cash-coin',
                    'warna' => 'warning',
                    'teks'  => 'Denda belum lunas: ' . Sirkulasi::rupiah($denda) . '.',
                    'url'   => route('member.denda'),
                ]);
            }
        }

        $view->with('notifAnggota', $notif);
    }
}