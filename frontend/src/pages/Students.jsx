import { useEffect, useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { FileDown, Pencil, Plus, Search, Trash2, Users } from 'lucide-react'
import { api } from '../api/client'
import Modal from '../components/Modal'
import StudentAvatar from '../components/StudentAvatar'
import {
  Badge, Card, ConfirmDialog, EmptyState, Field, formatDate, PageHeader, Pagination, Spinner,
} from '../components/ui'
import { useToast } from '../context/ToastContext'

const emptyStudent = { first_name: '', last_name: '', school_class_id: '', student_number: '', date_of_birth: '', notes: '' }

export default function Students() {
  const { show } = useToast()
  const navigate = useNavigate()
  const [params, setParams] = useSearchParams()
  const q = params.get('q') || ''
  const classId = params.get('class_id') || ''
  const [classes, setClasses] = useState([])
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [page, setPage] = useState(Number(params.get('page') || 1))
  const [form, setForm] = useState(null)
  const [saving, setSaving] = useState(false)
  const [toDelete, setToDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const load = () => api.get('/students', {
    q, class_id: classId, page, per_page: 15,
  }).then(setData).catch(() => {}).finally(() => setLoading(false))

  useEffect(() => {
    api.get('/classes').then((res) => setClasses(res.data)).catch(() => {})
  }, [])

  useEffect(() => {
    setLoading(true)
    load()
  }, [q, classId, page])

  const setFilter = (key, value) => {
    const next = new URLSearchParams(params)
    if (value) next.set(key, value)
    else next.delete(key)
    next.delete('page')
    setParams(next, { replace: true })
    setPage(1)
  }

  const saveStudent = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      const payload = { ...form, school_class_id: form.school_class_id || null }
      if (form.id) {
        await api.put(`/students/${form.id}`, payload)
        show('Fiche élève mise à jour.')
      } else {
        await api.post('/students', payload)
        show('Élève ajouté avec succès.')
      }
      setForm(null)
      await load()
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setSaving(false)
    }
  }

  const deleteStudent = async () => {
    setDeleting(true)
    try {
      await api.delete(`/students/${toDelete.id}`)
      show('Élève supprimé.')
      setToDelete(null)
      await load()
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setDeleting(false)
    }
  }

  const exportStudent = async (student) => {
    try {
      await api.download(`/reports/student/${student.id}`, {}, `observations-${student.last_name}.pdf`)
      show('Rapport PDF généré.')
    } catch (err) {
      show(err.message, 'error')
    }
  }

  return (
    <div className="page">
      <PageHeader
        title="Élèves"
        description="Recherchez un élève, consultez sa fiche et son historique d'observations."
        actions={<button className="btn btn-primary" onClick={() => setForm({ ...emptyStudent })}><Plus size={17} /> Nouvel élève</button>}
      />

      <div className="filter-bar">
        <div className="search-field"><Search size={17} /><input value={q} onChange={(e) => setFilter('q', e.target.value)} placeholder="Nom, prénom ou numéro..." /></div>
        <select className="select-field" value={classId} onChange={(e) => setFilter('class_id', e.target.value)}>
          <option value="">Toutes les classes</option>
          {classes.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
        </select>
        {(q || classId) && <button className="btn btn-ghost" onClick={() => { setParams({}, { replace: true }); setPage(1) }}>Réinitialiser</button>}
      </div>

      <Card className="table-card">
        {loading ? <Spinner /> : data?.data?.length ? (
          <>
            <div className="table-scroll">
              <table className="data-table">
                <thead><tr><th>Élève</th><th>Classe</th><th>Numéro</th><th>Observations</th><th>Dossier créé</th><th className="right">Actions</th></tr></thead>
                <tbody>
                  {data.data.map((student) => (
                    <tr key={student.id} onClick={() => navigate(`/students/${student.id}`)} className="clickable-row">
                      <td><div className="cell-title"><StudentAvatar student={student} /><div><strong>{student.full_name}</strong><small>Ouvrir la fiche →</small></div></div></td>
                      <td>{student.school_class ? <Badge color="indigo">{student.school_class.name}</Badge> : <Badge color="slate">Sans classe</Badge>}</td>
                      <td>{student.student_number || '—'}</td>
                      <td><strong>{student.observations_count}</strong></td>
                      <td>{formatDate(student.created_at)}</td>
                      <td className="right" onClick={(e) => e.stopPropagation()}>
                        <div className="row-actions">
                          <button className="icon-button" onClick={() => exportStudent(student)} title="Rapport PDF"><FileDown size={17} /></button>
                          <button className="icon-button" onClick={() => setForm({ ...student, school_class_id: student.school_class_id || '' })} title="Modifier"><Pencil size={16} /></button>
                          <button className="icon-button danger" onClick={() => setToDelete(student)} title="Supprimer"><Trash2 size={16} /></button>
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <Pagination meta={data} onChange={setPage} />
          </>
        ) : <EmptyState icon={Users} title="Aucun élève trouvé" description="Ajustez vos filtres ou ajoutez un nouvel élève." />}
      </Card>

      <Modal
        open={Boolean(form)}
        onClose={() => setForm(null)}
        title={form?.id ? 'Modifier la fiche élève' : 'Nouvel élève'}
        subtitle="Les observations restent rattachées à l'élève, même en changeant de classe."
        footer={<><button className="btn btn-ghost" onClick={() => setForm(null)}>Annuler</button><button className="btn btn-primary" onClick={saveStudent} disabled={saving}>{saving ? 'Enregistrement...' : 'Enregistrer'}</button></>}
      >
        {form && <form className="form-grid" onSubmit={saveStudent}>
          <Field label="Prénom" required><input value={form.first_name} onChange={(e) => setForm({ ...form, first_name: e.target.value })} required /></Field>
          <Field label="Nom" required><input value={form.last_name} onChange={(e) => setForm({ ...form, last_name: e.target.value })} required /></Field>
          <Field label="Classe"><select value={form.school_class_id} onChange={(e) => setForm({ ...form, school_class_id: e.target.value })}><option value="">Sans classe</option>{classes.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}</select></Field>
          <Field label="Numéro d'identification"><input value={form.student_number || ''} onChange={(e) => setForm({ ...form, student_number: e.target.value })} placeholder="Facultatif" /></Field>
          <Field label="Date de naissance"><input type="date" value={form.date_of_birth ? String(form.date_of_birth).slice(0, 10) : ''} onChange={(e) => setForm({ ...form, date_of_birth: e.target.value })} /></Field>
          <Field label="Notes" hint="Facultatif"><textarea rows="3" value={form.notes || ''} onChange={(e) => setForm({ ...form, notes: e.target.value })} /></Field>
        </form>}
      </Modal>

      <ConfirmDialog open={Boolean(toDelete)} onClose={() => setToDelete(null)} onConfirm={deleteStudent} loading={deleting}
        title="Supprimer cet élève ?" message={`La fiche de ${toDelete?.full_name} et toutes ses observations seront définitivement supprimées.`} />
    </div>
  )
}
