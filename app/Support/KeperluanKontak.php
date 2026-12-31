<?php

namespace App\Support;

/**
 * Lambang dan daftar keperluan pesan kontak.
 *
 * Dikumpulkan di sini karena SALINANNYA sudah pernah berbeda sendiri, dan
 * beda itu sampai ke pelanggan.
 *
 * Daftar ikonnya dulu diketik dua kali — sekali di kotak masuk, sekali di
 * halaman detailnya. Saat Orcha menambah keperluan ketujuh ("Tanya Event
 * Kantor") pada Desember 2026, tidak ada satu pun galat yang menandai bahwa
 * kedua salinan itu ketinggalan: saringannya memang punya tujuh pilihan
 * karena diambil dari API, tetapi lencananya jatuh ke ikon cadangan dan warna
 * abu dasar, sehingga "Event Kantor" tampak persis seperti "Lainnya" di kedua
 * layar. Pelanggan sungguhan sudah bisa memilihnya sejak hari itu.
 *
 * Yang ditaruh di sini IKONNYA saja. Warnanya tinggal di partials/gaya lewat
 * .ps-keperluan[data-keperluan=…] karena ia dipakai CSS, dan labelnya datang
 * dari Orcha lewat keperluan_label — lemon tidak pernah mengarang namanya.
 */
final class KeperluanKontak
{
    /**
     * Ikon per kode keperluan.
     *
     * Urutannya mengikuti config('orcha.keperluan_kontak'), dan PenjagaKeperluanKontak
     * menuntut keduanya sama persis — daftar yang kurang satu di sini berarti
     * satu keperluan yang tidak punya lambang.
     */
    public const IKON = [
        'open_trip' => 'bi-signpost-split',
        'private_trip' => 'bi-people',
        'study_tour' => 'bi-mortarboard',
        'event_kantor' => 'bi-building',
        'sewa_kendaraan' => 'bi-truck',
        'kerja_sama' => 'bi-briefcase',
        'lainnya' => 'bi-chat-dots',
    ];

    /** Cadangan untuk keperluan yang belum dikenal lemon. */
    public const IKON_CADANGAN = 'bi-chat-dots';

    public static function ikon(?string $kode): string
    {
        return self::IKON[$kode] ?? self::IKON_CADANGAN;
    }

    /** @return array<int, string> */
    public static function kode(): array
    {
        return array_keys(config('orcha.keperluan_kontak', self::IKON));
    }
}
