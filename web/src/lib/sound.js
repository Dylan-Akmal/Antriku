let context = null

/**
 * Bunyi "ding-dong" dua nada, dibuat langsung oleh browser (tanpa file audio).
 * Browser bisa menolak bunyi sebelum pengguna pernah mengklik halaman; itu diabaikan.
 */
export function playChime() {
  try {
    const AudioCtx = window.AudioContext || window.webkitAudioContext

    context ??= new AudioCtx()
    context.resume?.()

    const start = context.currentTime
    const notes = [
      [880, 0],
      [660, 0.28],
    ]

    for (const [frequency, offset] of notes) {
      const oscillator = context.createOscillator()
      const gain = context.createGain()

      oscillator.type = 'sine'
      oscillator.frequency.value = frequency

      gain.gain.setValueAtTime(0.0001, start + offset)
      gain.gain.exponentialRampToValueAtTime(0.35, start + offset + 0.02)
      gain.gain.exponentialRampToValueAtTime(0.0001, start + offset + 0.7)

      oscillator.connect(gain).connect(context.destination)
      oscillator.start(start + offset)
      oscillator.stop(start + offset + 0.75)
    }
  } catch {
    // Audio tidak tersedia; tampilan tetap berjalan.
  }
}