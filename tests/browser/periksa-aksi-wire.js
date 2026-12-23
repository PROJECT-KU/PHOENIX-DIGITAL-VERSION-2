/**
 * Membuktikan di PERAMBAN bahwa sebuah wire:click benar-benar MEMANGGIL
 * metodenya, bukan sekadar membaca properti bernama sama.
 *
 * Livewire 3 mengompilasi wire:click="namaAksi" menjadi
 *   Alpine.evaluate(el, "$wire." + ekspresi)
 * dan proxy $wire memulangkan DATA properti publik SEBELUM jatuh ke fallback
 * yang memanggil metode di server. Jadi begitu ada properti publik bernama
 * sama, ekspresinya menghasilkan nilai — dan Alpine hanya memanggil hasil yang
 * berupa fungsi. Tombolnya mati tanpa galat di konsol maupun di log.
 *
 * Yang membedakan di sini: ekspresi yang DIPANGGIL mengembalikan undefined
 * (Alpine memanggil fungsinya dan mengembalikan hasil pemanggilannya, yang
 * untuk aksi Livewire adalah janji), sedangkan ekspresi yang cuma dibaca
 * mengembalikan NILAI propertinya.
 *
 * Terukur 23 Des 2026, sebelum dan sesudah penggantian nama:
 *   sebelum: cariPemesan=NILAI ""   simpan=DIPANGGIL  nama=NILAI ""
 *   sesudah: cariPemesan=DIPANGGIL  simpan=DIPANGGIL  nama=NILAI ""
 *
 * Pakai dengan ukur.mjs pada tangkapan pratinjau yang Livewire-nya hidup:
 *   node tests/browser/ukur.mjs <url> 1280 /tmp/a.png \
 *     tests/browser/periksa-aksi-wire.js 720
 */
(() => {
  const el = document.querySelector('button[wire\\:click="cariPemesan"]');
  if (!el) return 'TOMBOL TIDAK DITEMUKAN';

  const coba = (ekspr) => {
    try {
      const hasil = window.Alpine.evaluate(el, '$wire.' + ekspr);

      return ekspr + '=' + (hasil === undefined ? 'DIPANGGIL' : 'NILAI ' + JSON.stringify(hasil));
    } catch (e) {
      return ekspr + '=LEMPAR ' + e.message;
    }
  };

  // simpan = metode murni (patokan "dipanggil"),
  // nama   = properti murni (patokan "cuma dibaca").
  return [coba('cariPemesan'), coba('simpan'), coba('nama')].join(' | ');
})()
