export const KATEGORI = ['Makanan', 'Minuman', 'Camilan']

const GAYA = {
  Makanan: { ikon: 'makanan', kotak: 'bg-clay/10 text-clay', teks: 'text-clay' },
  Minuman: { ikon: 'minuman', kotak: 'bg-leaf/10 text-leaf', teks: 'text-leaf' },
  Camilan: { ikon: 'camilan', kotak: 'bg-sun/25 text-wood', teks: 'text-wood' },
}

export function gayaKategori(kategori) {
  return GAYA[kategori] || GAYA.Makanan
}
