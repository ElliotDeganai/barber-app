/**
 * Formatage des dates — point d'entrée unique du front.
 *
 * Règle : un rendez-vous a lieu AU SALON. On l'affiche donc toujours dans le
 * fuseau du salon, jamais dans celui du navigateur. Un client qui consulte
 * son compte depuis l'étranger doit voir « jeudi 14:30 », pas l'heure locale
 * convertie.
 *
 * Le back envoie des dates ISO 8601 (Laravel sérialise en UTC avec un « Z »).
 * new Date() les interprète correctement ; c'est l'affichage qui doit être
 * contraint via l'option timeZone.
 */

export const SALON_TZ = 'Europe/Zurich'

/** Parse tolérant : ISO, « Y-m-d H:i » (Safari refuse l'espace), ou Date. */
function toDate(value) {
    if (value instanceof Date) return value
    if (!value) return null

    // « 2026-08-12 14:30 » -> « 2026-08-12T14:30 »
    const normalized = typeof value === 'string' && value.includes(' ') && !value.includes('T')
        ? value.replace(' ', 'T')
        : value

    const date = new Date(normalized)

    return Number.isNaN(date.getTime()) ? null : date
}

function format(value, options) {
    const date = toDate(value)

    return date ? date.toLocaleString('fr-CH', { timeZone: SALON_TZ, ...options }) : '—'
}

/** « jeudi 12 août 2026 à 14:30 » */
export function formatDateTimeLong(value) {
    return format(value, {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
    })
}

/** « jeu. 12 août, 14:30 » — pour les listes */
export function formatDateTimeShort(value) {
    return format(value, {
        weekday: 'short', day: 'numeric', month: 'short',
        hour: '2-digit', minute: '2-digit',
    })
}

/** « 12.08.2026 » */
export function formatDate(value) {
    return format(value, { day: '2-digit', month: '2-digit', year: 'numeric' })
}

/** « 14:30 » */
export function formatTime(value) {
    return format(value, { hour: '2-digit', minute: '2-digit' })
}

/** Étiquette d'onglet de jour : { weekday: 'JEU', number: 12 } */
export function dayLabel(value) {
    const date = toDate(value)

    if (!date) return { weekday: '', number: '' }

    return {
        weekday: date.toLocaleDateString('fr-CH', { timeZone: SALON_TZ, weekday: 'short' })
            .replace('.', '').toUpperCase(),
        number: date.toLocaleDateString('fr-CH', { timeZone: SALON_TZ, day: 'numeric' }),
    }
}

/**
 * Format attendu par le back : « Y-m-d H:i », interprété par Carbon dans le
 * fuseau de l'application. Ne jamais envoyer d'ISO avec « Z » depuis un
 * sélecteur de créneau : l'heure choisie est une heure de salon, pas un instant UTC.
 */
export function toServerDateTime(day, time) {
    return `${day} ${time}`
}

/**
 * Date du jour au format « Y-m-d », dans le fuseau du salon.
 * new Date().toISOString().slice(0,10) donne la date UTC : après 22h en été,
 * un formulaire de saisie de vente proposait déjà le lendemain.
 */
export function todayInSalonTz() {
    const parts = new Intl.DateTimeFormat('sv-SE', {
        timeZone: SALON_TZ, year: 'numeric', month: '2-digit', day: '2-digit',
    }).format(new Date())

    return parts   // le format suédois est justement « YYYY-MM-DD »
}
