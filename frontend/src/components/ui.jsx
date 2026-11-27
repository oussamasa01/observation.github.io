import { ChevronLeft, ChevronRight, Inbox, Loader2 } from 'lucide-react'
import Modal from './Modal'

export const CATEGORIES = [
  'Comportement',
  'Discipline',
  'Travail en classe',
  'Participation',
  'Respect des règles',
  'Retard',
  'Absence',
  'Progrès',
  'Observation générale',
]

export const CATEGORY_COLORS = {
  Comportement: 'violet',
  Discipline: 'rose',
  'Travail en classe': 'blue',
  Participation: 'teal',
  'Respect des règles': 'indigo',
  Retard: 'amber',
  Absence: 'rose',
  'Progrès': 'green',
  'Observation générale': 'slate',
}

export function Badge({ children, color = 'slate' }) {
  return <span className={`badge badge-${color}`}>{children}</span>
}

export function CategoryBadge({ category }) {
  return <Badge color={CATEGORY_COLORS[category] || 'slate'}>{category}</Badge>
}

export function Card({ children, className = '', ...props }) {
  return <div className={`card ${className}`} {...props}>{children}</div>
}

export function PageHeader({ title, description, actions }) {
  return (
    <div className="page-header">
      <div>
        <h1>{title}</h1>
        {description && <p>{description}</p>}
      </div>
      {actions && <div className="page-actions">{actions}</div>}
    </div>
  )
}

export function Spinner({ label = 'Chargement...' }) {
  return <div className="loading-state"><Loader2 className="spin" size={26} /><span>{label}</span></div>
}

export function EmptyState({ icon: Icon = Inbox, title, description }) {
  return (
    <div className="empty-state">
      <div className="empty-icon"><Icon size={26} /></div>
      <h3>{title}</h3>
      {description && <p>{description}</p>}
    </div>
  )
}

export function Pagination({ meta, onChange }) {
  if (!meta || meta.last_page <= 1) return null
  const pages = []
  for (let i = Math.max(1, meta.current_page - 2); i <= Math.min(meta.last_page, meta.current_page + 2); i++) {
    pages.push(i)
  }
  return (
    <div className="pagination">
      <span>{meta.total} résultat(s) · page {meta.current_page}/{meta.last_page}</span>
      <div>
        <button disabled={meta.current_page <= 1} onClick={() => onChange(meta.current_page - 1)}><ChevronLeft size={16} /></button>
        {pages.map((page) => (
          <button key={page} className={page === meta.current_page ? 'active' : ''} onClick={() => onChange(page)}>{page}</button>
        ))}
        <button disabled={meta.current_page >= meta.last_page} onClick={() => onChange(meta.current_page + 1)}><ChevronRight size={16} /></button>
      </div>
    </div>
  )
}

export function ConfirmDialog({ open, onClose, onConfirm, title, message, confirmLabel = 'Supprimer', loading = false }) {
  return (
    <Modal
      open={open}
      onClose={onClose}
      title={title}
      size="sm"
      footer={
        <>
          <button className="btn btn-ghost" onClick={onClose}>Annuler</button>
          <button className="btn btn-danger" onClick={onConfirm} disabled={loading}>
            {loading ? 'Suppression...' : confirmLabel}
          </button>
        </>
      }
    >
      <p className="confirm-message">{message}</p>
    </Modal>
  )
}

export function Field({ label, required, error, hint, children }) {
  return (
    <label className="field">
      <span className="field-label">{label}{required && <em>*</em>}</span>
      {children}
      {hint && <small>{hint}</small>}
      {error && <small className="field-error">{error}</small>}
    </label>
  )
}

export function formatDate(value, withTime = false) {
  if (!value) return '—'
  return new Date(value).toLocaleDateString('fr-FR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
  })
}
