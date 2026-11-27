import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { ClipboardList, Filter, Pencil, Plus, Search, Trash2 } from 'lucide-react'
import { api } from '../api/client'
import Modal from '../components/Modal'
import StudentPicker from '../components/StudentPicker'
import StudentAvatar from '../components/StudentAvatar'
import {
  Card, CategoryBadge, CATEGORIES, ConfirmDialog, EmptyState, Field, formatDate, PageHeader, Pagination, Spinner,
} from '../components/ui'
import { useToast } from '../context/ToastContext'

const emptyObservation = () => ({
  student_id: null,
  category: 'Comportement',
  description: '',
  teacher_name: '',
  observation_date: new Date().toISOString().slice(0, 10),
})

export default function Observations() {
  const { show } = useToast()
  const [params, setParams] = useSearchParams()
  const [classes, setClasses] = useState([])
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [page, setPage] = useState(Number(params.get('page') || 1))
  const [filters, setFilters] = useState({
    q: params.get('q') || '',
    class_id: params.get('class_id') || '',
    category: params.get('category') || '',
    from: params.get('from') || '',
    to: params.get('to') || '',
  })
  const [form, setForm] = useState(null)
  const [saving, setSaving] = useState(false)
  const [toDelete, setToDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const load = () => api.get('/observations', { ...filters, page, per_page: 15 })
    .then(setData).catch(() => {}).finally(() => setLoading(false))

  useEffect(() => {
    api.get('/classes').then((res) => setClasses(res.data)).catch(() => {})
  }, [])

  useEffect(() => { load() }, [filters, page])

  useEffect(() => {
    if (params.get('add') === '1') {
      setForm(emptyObservation())
      params.delete('add')
      setParams(params, { replace: true })
    }
  }, [])

  const updateFilter = (key, value) => {
    setFilters((current) => ({ ...current, [key]: value }))
    setPage(1)
  }

  const saveObservation = async (event) => {
    event.preventDefault()
    if (!form.student_id) return show('Sélectionnez un élève.', 'error')
    setSaving(true)
    try {
      if (form.id) {
        await api.put(`/observations/${form.id}`, form)
        show('Observation mise à jour.')
      } else {
        await api.post('/observations', form)
        show('Observation enregistrée.')
      }
      setForm(null)
      await load()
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
      await load()
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setDeleting(false)
    }
  }

  const hasFilters = Object.values(filters).some(Boolean)

  return (
    <div className="page">
      <PageHeader
        title="Observations"
        description="Consultez, filtrez et gérez toutes les observations de l'établissement."
        actions={<button className="btn btn-primary" onClick={() => setForm(emptyObservation())}><Plus size={17} /> Nouvelle observation</button>}
      />

      <Card className="filter-card">
        <div className="filter-grid">
          <div className="search-field"><Search size={17} /><input value={filters.q} onChange={(e) => updateFilter('q', e.target.value)} placeholder="Description ou élève..." /></div>
          <select className="select-field" value={filters.class_id} onChange={(e) => updateFilter('class_id', e.target.value)}>
            <option value="">Toutes les classes</option>
            {classes.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
          <select className="select-field" value={filters.category} onChange={(e) => updateFilter('category', e.target.value)}>
            <option value="">Toutes les catégories</option>
            {CATEGORIES.map((c) => <option key={c}>{c}</option>)}
          </select>
          <input type="date" className="date-field" value={filters.from} onChange={(e) => updateFilter('from', e.target.value)} title="Du" />
          <input type="date" className="date-field" value={filters.to} onChange={(e) => updateFilter('to', e.target.value)} title="Au" />
          {hasFilters && <button className="btn btn-ghost" onClick={() => setFilters({ q: '', class_id: '', category: '', from: '', to: '' })}><Filter size={15} /> Effacer</button>}
        </div>
      </Card>

      <Card className="table-card">
        {loading ? <Spinner /> : data?.data?.length ? (
          <>
            <div className="table-scroll">
              <table className="data-table">
                <thead><tr><th>Date</th><th>Élève</th><th>Classe</th><th>Catégorie</th><th>Description</th><th>Responsable</th><th className="right">Actions</th></tr></thead>
                <tbody>
                  {data.data.map((obs) => (
                    <tr key={obs.id}>
                      <td className="nowrap">{formatDate(obs.observation_date)}</td>
                      <td><div className="cell-title"><StudentAvatar student={obs.student} /><strong>{obs.student?.full_name}</strong></div></td>
                      <td>{obs.student?.school_class?.name || '—'}</td>
                      <td><CategoryBadge category={obs.category} /></td>
                      <td className="description-cell">{obs.description}</td>
                      <td>{obs.teacher_name || '—'}</td>
                      <td className="right"><div className="row-actions">
                        <button className="icon-button" onClick={() => setForm({ ...obs, observation_date: String(obs.observation_date).slice(0, 10), studentLabel: obs.student?.full_name })} title="Modifier"><Pencil size={16} /></button>
                        <button className="icon-button danger" onClick={() => setToDelete(obs)} title="Supprimer"><Trash2 size={16} /></button>
                      </div></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <Pagination meta={data} onChange={setPage} />
          </>
        ) : <EmptyState icon={ClipboardList} title="Aucune observation" description={hasFilters ? 'Aucun résultat pour ces filtres.' : 'Ajoutez une observation depuis une fiche élève.'} />}
      </Card>

      <Modal
        open={Boolean(form)}
        onClose={() => setForm(null)}
        title={form?.id ? 'Modifier l\'observation' : 'Nouvelle observation'}
        subtitle="L'observation restera liée à l'élève sélectionné."
        footer={<><button className="btn btn-ghost" onClick={() => setForm(null)}>Annuler</button><button className="btn btn-primary" onClick={saveObservation} disabled={saving}>{saving ? 'Enregistrement...' : 'Enregistrer'}</button></>}
      >
        {form && <form className="form-grid" onSubmit={saveObservation}>
          <Field label="Élève concerné" required>
            {form.id ? <input value={form.studentLabel || ''} disabled /> :
              <StudentPicker value={form.student_id} label={form.studentLabel} onChange={(student) => setForm({ ...form, student_id: student.id, studentLabel: student.full_name })} />}
          </Field>
          <Field label="Catégorie" required><select value={form.category} onChange={(e) => setForm({ ...form, category: e.target.value })}>{CATEGORIES.map((c) => <option key={c}>{c}</option>)}</select></Field>
          <Field label="Date de l'observation" required><input type="date" value={form.observation_date} onChange={(e) => setForm({ ...form, observation_date: e.target.value })} required /></Field>
          <Field label="Enseignant / responsable" hint="Facultatif"><input value={form.teacher_name || ''} onChange={(e) => setForm({ ...form, teacher_name: e.target.value })} placeholder="ex. M. Amrani" /></Field>
          <Field label="Description" required><textarea rows="5" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} placeholder="Décrivez l'observation en détail..." required /></Field>
        </form>}
      </Modal>

      <ConfirmDialog open={Boolean(toDelete)} onClose={() => setToDelete(null)} onConfirm={deleteObservation} loading={deleting}
        title="Supprimer l'observation ?" message="Cette action est définitive et retirera l'observation de l'historique de l'élève." />
    </div>
  )
}
