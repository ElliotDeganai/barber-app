/**
 * Libellés des statuts de rendez-vous.
 *
 * Les valeurs stockées en base sont en anglais (contrainte du cahier des
 * charges) ; elles ne doivent jamais s'afficher telles quelles. Ce module est
 * le seul endroit où la traduction existe.
 */
const LABELS = {
    pending:          'En attente',
    confirmed:        'Confirmé',
    refused:          'Refusé',
    cancelled:        'Annulé',
    counter_proposed: 'Autre créneau proposé',
    counter_accepted: 'Confirmé',
    counter_refused:  'Proposition refusée',
    completed:        'Réalisé',
}

/** Statuts qui appellent l'attention du barbier ou signalent un échec. */
const WARNING = ['refused', 'cancelled', 'counter_refused']
const PENDING = ['pending', 'counter_proposed']

export function statusLabel(status) {
    return LABELS[status] || status
}

export function isWarningStatus(status) {
    return WARNING.includes(status)
}

export function isPendingStatus(status) {
    return PENDING.includes(status)
}

/** Classe de pastille associée, pour un rendu cohérent partout. */
export function statusClass(status) {
    return {
        'pill--warn':    isWarningStatus(status),
        'pill--pending': isPendingStatus(status),
    }
}
