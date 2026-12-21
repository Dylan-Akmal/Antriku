export const COUNTER_STATUS = {
  open: { label: 'Buka', badge: 'bg-emerald-100 text-emerald-700' },
  paused: { label: 'Dijeda', badge: 'bg-amber-100 text-amber-700' },
  closed: { label: 'Tutup', badge: 'bg-slate-100 text-slate-600' },
}

export function counterStatus(counter) {
  return COUNTER_STATUS[counter?.status] ?? COUNTER_STATUS.closed
}

export function holderId(counter) {
  const id = counter?.current_staff?.id ?? counter?.current_staff_id ?? null
  return id === null ? null : Number(id)
}

export function holderName(counter) {
  return counter?.current_staff?.name ?? null
}

export function isHeldBy(counter, user) {
  return Boolean(user) && holderId(counter) === Number(user.id)
}

export function unitLabel(location) {
  return (location?.unit_label ?? 'Loket').toLowerCase()
}