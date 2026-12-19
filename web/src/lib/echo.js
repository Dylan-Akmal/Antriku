import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

window.Pusher = Pusher

let instance = null

/**
 * Koneksi Reverb dibuat sekali, saat pertama kali dibutuhkan.
 * @returns {Echo}
 */
export function useEcho() {
  if (!instance) {
    const port = Number(import.meta.env.VITE_REVERB_PORT)

    instance = new Echo({
      broadcaster: 'reverb',
      key: import.meta.env.VITE_REVERB_APP_KEY,
      wsHost: import.meta.env.VITE_REVERB_HOST,
      wsPort: port,
      wssPort: port,
      forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
      enabledTransports: ['ws', 'wss'],
    })
  }

  return instance
}