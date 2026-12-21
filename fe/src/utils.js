export function rupiah(nilai) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(nilai || 0)
}

export function rupiahSingkat(nilai) {
  const angka = Number(nilai) || 0

  if (angka >= 1_000_000) {
    return `Rp ${(angka / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`
  }

  if (angka >= 1_000) {
    return `Rp ${Math.round(angka / 1_000)} rb`
  }

  return rupiah(angka)
}

export function angkaRibuan(nilai) {
  const angka = hanyaAngka(nilai)
  if (!angka) return ''

  return new Intl.NumberFormat('id-ID').format(Number(angka))
}

export function hanyaAngka(nilai) {
  return String(nilai ?? '').replace(/\D/g, '')
}

export function waktu(nilai) {
  return new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(new Date(nilai))
}

export function tanggalHariIni() {
  const sekarang = new Date()
  const lokal = new Date(sekarang.getTime() - sekarang.getTimezoneOffset() * 60000)
  return lokal.toISOString().slice(0, 10)
}
