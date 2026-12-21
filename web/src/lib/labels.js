export const CATEGORY_LABELS = {
  clinic: 'Klinik',
  barbershop: 'Barbershop',
  campus: 'Layanan kampus',
  workshop: 'Bengkel',
  restaurant: 'Restoran',
  other: 'Lainnya',
}

/** day_of_week ISO: 1 = Senin ... 7 = Minggu */
export const DAY_NAMES = {
  1: 'Senin',
  2: 'Selasa',
  3: 'Rabu',
  4: 'Kamis',
  5: 'Jumat',
  6: 'Sabtu',
  7: 'Minggu',
}

export const TICKET_STATUS_LABELS = {
  waiting: 'Menunggu',
  called: 'Dipanggil',
  serving: 'Sedang dilayani',
  done: 'Selesai',
  no_show: 'Tidak hadir',
  cancelled: 'Dibatalkan',
  expired: 'Kedaluwarsa',
}

/** Hari ini dalam format ISO (Minggu = 7). */
export function todayIso() {
  return new Date().getDay() || 7
}

/**
 * "08:00:00" -> "08:00"
 * @param {string|null} value
 */
export function shortTime(value) {
  return value ? String(value).slice(0, 5) : ''
}

export const PRIORITY_REASON_LABELS = {
  elderly: 'Lansia',
  disability: 'Disabilitas',
  pregnant: 'Ibu hamil',
  other: 'Lainnya',
}

export const RESERVATION_STATUS_LABELS = {
  booked: 'Dipesan',
  checked_in: 'Sudah hadir',
  completed: 'Selesai',
  cancelled: 'Dibatalkan',
  no_show: 'Tidak hadir',
}