import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import {
  ArrowLeft, CalendarDays, ClipboardList, FileDown, GraduationCap, Hash, Pencil, Plus, Trash2,
} from 'lucide-react'
import { api } from '../api/client'
import Modal from '../components/Modal'
import StudentAvatar from '../components/StudentAvatar'
import {
  Badge, Card, CategoryBadge, CATEGORIES, ConfirmDialog, EmptyState, Field, formatDate, Spinner,
} from '../components/ui'
import { useToast } from '../context/ToastContext'

const emptyObservation = () => ({
  category: 'Comportement',
  description: '',
  teacher_name: '',
  observation_date: new Date().toISOString().slice(0, 10),
})

export default function StudentDetail() {
  const { id } = useParams()
  const { show } = useToast()
  const [student, setStudent] = useState(null)
  const [observations, setObservations] = useState([])
  const [classes, setClasses] = useState([])
  const [loading, setLoading] = useState(true)
  const [filters, setFilters] = useState({ category: '', from: '', to: '' })
  const [form, setForm] = useState(null)
  const [editForm, setEditForm] = useState(null)
  const [saving, setSaving] = useState(false)
  const [toDelete, setToDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const loadStudent = () => api.get(`/students/${id}`).then((res) => setStudent(res.data)).catch(() => {})

  const loadObservations = () => api.get(`/students/${id}/observations`, filters)
    .then((res) => setObservations(res.data)).catch(() => {})

  useEffect(() => {
    Promise.all([loadStudent(), loadObservations()]).finally(() => setLoading(false))
    api.get('/classes').then((res) => setClasses(res.data)).catch(() => {})
  }, [id])

  useEffect(() => {
    loadObservations()
  }, [filters])

  const saveObservation = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      if (form.id) {
        await api.put(`/observations/${form.id}`, form)
        show('Observation mise à jour.')
      } else {
        await api.post('/observations', { ...form, student_id: Number(id) })
        show('Observation ajoutée à l\'historique.')
      }
      setForm(null)
      await Promise.all([loadStudent(), loadObservations()])
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setSaving(false)
    }
  }

  const saveStudent = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      await api.put(`/students/${id}`, { ...editForm, school_class_id: editForm.school_class_id || null })
      show('Fiche élève mise à jour.')
      setEditForm(null)
      await loadStudent()
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setSaving(false)
    }
  }

  const deleteObservation = async () => {
    setDeleting(true)
    try {
      await api.delete(`/observations/${toDelete.id}`)
      show('Observation supprimée.')
      setToDelete(null)
      await Promise.all([loadStudent(), loadObservations()])
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setDeleting(false)
    }
  }

  const exportPdf = async () => {
    try {
      await api.download(`/reports/student/${id}`, {}, `observations-${student?.last_name}.pdf`)
      show('Rapport individuel généré.')
    } catch (err) {
      show(err.message, 'error')
    }
  }

  if (loading) return <Spinner />
  if (!student) return <EmptyState title="Élève introuvable" description="Cette fiche n'existe plus ou n'est pas accessible." />

  return (
    <div className="page">
      <Link to="/students" className="back-link"><ArrowLeft size={16} /> Retour aux élèves</Link>

      <div className="student-hero">
        <div className="student-hero-main">
          <StudentAvatar student={student} size="hero" />
          <div>
            <h1>{student.full_name}</h1>
            <div className="student-hero-meta">
              {student.school_class ? <Badge color="indigo"><GraduationCap size={13} /> {student.school_class.name}</Badge> : <Badge color="slate">Sans classe</Badge>}
              {student.student_number && <Badge color="slate"><Hash size={13} /> {student.student_number}</Badge>}
              <span><CalendarDays size={14} /> Dossier créé le {formatDate(student.created_at)}</span>
            </div>
          </div>
        </div>
        <div className="student-hero-actions">
          <button className="btn btn-ghost" onClick={exportPdf}><FileDown size={17} /> Rapport PDF</button>
          <button className="btn btn-primary" onClick={() => setForm(emptyObservation())}><Plus size={17} /> Ajouter une observation</button>
        </div>
      </div>

      <div className="detail-layout">
        <div className="detail-main">
          <Card>
            <div className="card-heading">
              <div><h2>Historique des observations</h2><p>{student.observations_count} observation(s) au total · ordre chronologique décroissant</p></div>
              <ClipboardList size={19} className="muted-icon" />
            </div>

            <div className="filter-bar compact-filters">
              <select className="select-field" value={filters.category} onChange={(e) => setFilters({ ...filters, category: e.target.value })}>
                <option value="">Toutes les catégories</option>
                {CATEGORIES.map((c) => <option key={c}>{c}</option>)}
              </select>
              <input type="date" className="date-field" value={filters.from} onChange={(e) => setFilters({ ...filters, from: e.target.value })} title="Du" />
              <input type="date" className="date-field" value={filters.to} onChange={(e) => setFilters({ ...filters, to: e.target.value })} title="Au" />
              {(filters.category || filters.from || filters.to) && <button className="btn btn-ghost" onClick={() => setFilters({ category: '', from: '', to: '' })}>Effacer</button>}
            </div>

            {observations.length ? (
              <div className="timeline">
                {observations.map((obs) => (
                  <div className="timeline-item" key={obs.id}>
                    <div className="timeline-marker" />
                    <div className="timeline-card">
                      <div className="timeline-head">
                        <CategoryBadge category={obs.category} />
                        <span className="timeline-date">{formatDate(obs.observation_date)}</span>
                        <div className="row-actions">
                          <button className="icon-button" onClick={() => setForm({ ...obs, observation_date: String(obs.observation_date).slice(0, 10) })} title="Modifier"><Pencil size={15} /></button>
                          <button className="icon-button danger" onClick={() => setToDelete(obs)} title="Supprimer"><Trash2 size={15} /></button>
                        </div>
                      </div>
                      <p>{obs.description}</p>
                      <div className="timeline-foot">
                        {obs.teacher_name ? `Par ${obs.teacher_name}` : 'Enseignant non précisé'}
                        <span>·</span> Ajouté le {formatDate(obs.created_at, true)}
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            ) : <EmptyState icon={ClipboardList} title="Aucune observation" description="Ajoutez la première observation pour cet élève." />}
          </Card>
        </div>

        <aside className="detail-side">
          <Card>
            <h2 className="side-title">Fiche de l'élève</h2>
            <dl className="detail-list">
              <div><dt>Nom</dt><dd>{student.last_name}</dd></div>
              <div><dt>Prénom</dt><dd>{student.first_name}</dd></div>
              <div><dt>Classe</dt><dd>{student.school_class?.name || 'Non assignée'}</dd></div>
              <div><dt>Numéro</dt><dd>{student.student_number || '—'}</dd></div>
              <div><dt>Né(e) le</dt><dd>{formatDate(student.date_of_birth)}</dd></div>
              <div><dt>Créé le</dt><dd>{formatDate(student.created_at)}</dd></div>
            </dl>
            {student.notes && <div className="student-notes"><strong>Notes</strong><p>{student.notes}</p></div>}
            <button className="btn btn-soft btn-block" onClick={() => setEditForm({ ...student, school_class_id: student.school_class_id || '' })}><Pencil size={16} /> Modifier la fiche</button>
          </Card>
          <Card className="side-tip">
            <strong>Astuce</strong>
            <p>L'historique reste attaché à l'élève même s'il change de classe. Utilisez les filtres pour retrouver une observation précise.</p>
          </Card>
        </aside>
      </div>

      <Modal
        open={Boolean(form)}
        onClose={() => setForm(null)}
        title={form?.id ? 'Modifier l\'observation' : 'Nouvelle observation'}
        subtitle={`Élève : ${student.full_name}`}
        footer={<><button className="btn btn-ghost" onClick={() => setForm(null)}>Annuler</button><button className="btn btn-primary" onClick={saveObservation} disabled={saving}>{saving ? 'Enregistrement...' : 'Enregistrer'}</button></>}
      >
        {form && <form className="form-grid" onSubmit={saveObservation}>
          <Field label="Catégorie" required><select value={form.category} onChange={(e) => setForm({ ...form, category: e.target.value })}>{CATEGORIES.map((c) => <option key={c}>{c}</option>)}</select></Field>
          <Field label="Date de l'observation" required><input type="date" value={form.observation_date} onChange={(e) => setForm({ ...form, observation_date: e.target.value })} required /></Field>
          <Field label="Enseignant / responsable" hint="Facultatif"><input value={form.teacher_name || ''} onChange={(e) => setForm({ ...form, teacher_name: e.target.value })} placeholder="ex. Mme Bennani" /></Field>
          <Field label="Description" required><textarea rows="6" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} placeholder="Décrivez l'observation en détail..." required /></Field>
        </form>}
      </Modal>

      <Modal
        open={Boolean(editForm)}
        onClose={() => setEditForm(null)}
        title="Modifier la fiche élève"
        subtitle="Le changement de classe ne modifie pas l'historique des observations."
        footer={<><button className="btn btn-ghost" onClick={() => setEditForm(null)}>Annuler</button><button className="btn btn-primary" onClick={saveStudent} disabled={saving}>{saving ? 'Enregistrement...' : 'Enregistrer'}</button></>}
      >
        {editForm && <form className="form-grid" onSubmit={saveStudent}>
          <Field label="Prénom" required><input value={editForm.first_name} onChange={(e) => setEditForm({ ...editForm, first_name: e.target.value })} required /></Field>
          <Field label="Nom" required><input value={editForm.last_name} onChange={(e) => setEditForm({ ...editForm, last_name: e.target.value })} required /></Field>
          <Field label="Classe"><select value={editForm.school_class_id} onChange={(e) => setEditForm({ ...editForm, school_class_id: e.target.value })}><option value="">Sans classe</option>{classes.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}</select></Field>
          <Field label="Numéro d'identification"><input value={editForm.student_number || ''} onChange={(e) => setEditForm({ ...editForm, student_number: e.target.value })} /></Field>
          <Field label="Date de naissance"><input type="date" value={editForm.date_of_birth ? String(editForm.date_of_birth).slice(0, 10) : ''} onChange={(e) => setEditForm({ ...editForm, date_of_birth: e.target.value })} /></Field>
          <Field label="Notes"><textarea rows="3" value={editForm.notes || ''} onChange={(e) => setEditForm({ ...editForm, notes: e.target.value })} /></Field>
        </form>}
      </Modal>

      <ConfirmDialog open={Boolean(toDelete)} onClose={() => setToDelete(null)} onConfirm={deleteObservation} loading={deleting}
        title="Supprimer l'observation ?" message="Cette observation sera définitivement retirée de l'historique de l'élève." />
    </div>
  )
}
