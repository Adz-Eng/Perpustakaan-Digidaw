{{--
    Ikon tab browser (di sebelah judul halaman). Ikonnya mengikuti modul yang sedang dibuka.
    File ikon ada di public/favicons/*.svg. Halaman tanpa nama route memakai ikon bawaan (buku).
--}}
@php
    $namaRute = request()->route()?->getName() ?? '';

    // [awalan nama route => nama file ikon]. Yang lebih spesifik harus di atas.
    $petaIkon = [
        'dashboard'          => 'house-door-fill',
        'member.dashboard'   => 'house-door-fill',
        'member.katalog'     => 'book-fill',
        'member.buku'        => 'book-fill',
        'member.peminjaman'  => 'arrow-up-right-square-fill',
        'member.denda'       => 'cash-coin',
        'member.ebook'       => 'tablet-fill',
        'member.profil'      => 'person-circle',
        'buku.eksemplar'     => 'upc-scan',
        'buku'               => 'book-fill',
        'penulis'            => 'person-lines-fill',
        'penerbit'           => 'building-fill',
        'kategori'           => 'tags-fill',
        'rak'                => 'bookshelf',
        'ebook'              => 'tablet-fill',
        'anggota'            => 'people-fill',
        'petugas'            => 'person-badge-fill',
        'peminjaman'         => 'arrow-up-right-square-fill',
        'pengembalian'       => 'arrow-return-left',
        'denda'              => 'cash-coin',
        'laporan'            => 'bar-chart-fill',
        'pengaturan'         => 'gear-fill',
        'profile'            => 'person-circle',
    ];

    $fileIkon = 'book-half';
    foreach ($petaIkon as $awalan => $berkas) {
        if ($namaRute === $awalan || str_starts_with($namaRute, $awalan . '.')) {
            $fileIkon = $berkas;
            break;
        }
    }
@endphp
<link rel="icon" type="image/svg+xml" href="{{ asset('favicons/' . $fileIkon . '.svg') }}">
<link rel="alternate icon" href="{{ asset('favicon.ico') }}">