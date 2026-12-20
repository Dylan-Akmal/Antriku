const GUEST_ID_KEY = 'antriku_guest_id'
const GUEST_NAME_KEY = 'antriku_guest_name'

function makeUuid() {
  if (globalThis.crypto?.randomUUID) {
    return globalThis.crypto.randomUUID()
  }

  // Cadangan untuk browser lama atau akses lewat IP non-HTTPS.
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
    const random = (Math.random() * 16) | 0
    const value = char === 'x' ? random : (random & 0x3) | 0x8

    return value.toString(16)
  })
}

/**
 * ID perangkat tamu, dibuat sekali lalu disimpan di browser.
 * Dikirim sebagai header X-Guest-Id saat mengambil nomor.
 * @returns {string}
 */
export function guestId() {
  let id = localStorage.getItem(GUEST_ID_KEY)

  if (!id) {
    id = makeUuid()
    localStorage.setItem(GUEST_ID_KEY, id)
  }

  return id
}

/** @returns {string} */
export function savedGuestName() {
  return localStorage.getItem(GUEST_NAME_KEY) ?? ''
}

/** @param {string} name */
export function rememberGuestName(name) {
  localStorage.setItem(GUEST_NAME_KEY, name)
}