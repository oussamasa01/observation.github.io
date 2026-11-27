import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import {
  Eye, FileUp, GraduationCap, Loader2, Pencil, Plus, Search, Trash2, UploadCloud, Users,
} from 'lucide-react'
import { api } from '../api/client'
import Modal from '../components/Modal'
import {
  Badge, Card, ConfirmDialog, EmptyState, Field, PageHeader, Spinner,
} from '../components/ui'
import { useToast } from '../context/ToastContext'

const emptyClass = { name: '', level: '', section: '', school_year: '2026/2027', notes: '' }

export default function Classes() {
  const { show } = useToast()
  const [searchParams, setSearchParams] = useSearchParams()
  const [classes, setClasses] = useState([])
  const [loading, setLoading] = useState(true)
  const [search, setSearch] = useState('')
  const [form, setForm] = useState(null)
  const [saving, setSaving] = useState(false)
  const [toDelete, setToDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const [importOpen, setImportOpen] = useState(searchParams.get('import') === '1')
  const [file, setFile] = useState(null)
  const [preview, setPreview] = useState(null)
  const [previewing, setPreviewing] = useState(false)
  const [rows, setRows] = useState([])
  const [committing, setCommitting] = useState(false)

  const load = () => api.get('/classes').then((data) => setClasses(data.data)).catch(() => {})

  useEffect(() => {
    load().finally(() => setLoading(false))
  }, [])

  useEffect(() => {
    if (searchParams.get('import') === '1') setImportOpen(true)
  }, [searchParams])

  const closeImport = () => {
    setImportOpen(false)
    setSearchParams({}, { replace: true })
    setPreview(null)
    setFile(null)
    setRows([])
  }

  const saveClass = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      if (form.id) {
        await api.put(`/classes/${form.id}`, form)
        show('Classe mise à jour.')
      } else {
        await api.post('/classes', form)
        show('Classe créée avec succès.')
      }
      setForm(null)
      await load()
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setSaving(false)
    }
  }

  const deleteClass = async () => {
    setDeleting(true)
    try {
      const result = await api.delete(`/classes/${toDelete.id}`)
      show(result.message)
      setToDelete(null)
      await load()
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setDeleting(false)
    }
  }

  const uploadPreview = async () => {
    if (!file) return
    setPreviewing(true)
    try {
      const data = await api.upload('/imports/preview', (() => {
        const fd = new FormData()
        fd.append('file', file)
        return fd
      })())
      setPreview(data)
      setRows(data.rows.map((row) => ({ ...row })))
      if (!data.total) show('Aucun élève détecté dans ce PDF.', 'error')
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setPreviewing(false)
    }
  }

  const toggleRow = (index, checked) => {
    setRows((items) => items.map((row, i) => (i === index ? { ...row, selected: checked } : row)))
  }

  const updateRow = (index, key, value) => {
    setRows((items) => items.map((row, i) => (i === index ? { ...row, [key]: value } : row)))
  }

  const commitImport = async () => {
    const selected = rows.filter((row) => row.selected)
    if (!selected.length) return show('Sélectionnez au moins un élève.', 'error')
    setCommitting(true)
    try {
      const result = await api.post('/imports/commit', {
        rows: selected.map((row) => ({
          first_name: row.first_name,
          last_name: row.last_name,
          student_number: row.student_number,
          class_id: row.class_id || null,
          class_name: row.class_id ? null : row.class_name,
          school_year: preview.school_year,
        })),
      })
      show(result.message)
      closeImport()
      await load()
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setCommitting(false)
    }
  }

  const filtered = classes.filter((item) => item.name.toLowerCase().includes(search.toLowerCase()))

  return (
    <div className="page">
      <PageHeader
        title="Classes"
        description="Organisez vos groupes et importez les listes d'élèves issues des PDF."
        actions={<button className="btn btn-primary" onClick={() => setForm({ ...emptyClass })}><Plus size={17} /> Nouvelle classe</button>}
      />

      <div className="filter-bar">
        <div className="search-field"><Search size={17} /><input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Rechercher une classe..." /></div>
        <button className="btn btn-soft" onClick={() => setImportOpen(true)}><FileUp size={17} /> Importer une liste PDF</button>
      </div>

      <Card className="table-card">
        {loading ? <Spinner /> : filtered.length ? (
          <div className="table-scroll">
            <table className="data-table">
              <thead>
                <tr><th>Classe</th><th>Niveau</th><th>Section</th><th>Année</th><th>Élèves</th><th>Observations</th><th className="right">Actions</th></tr>
              </thead>
              <tbody>
                {filtered.map((item) => (
                  <tr key={item.id}>
                    <td><div className="cell-title"><span className="cell-icon"><GraduationCap size={16} /></span><strong>{item.name}</strong></div></td>
                    <td>{item.level || '—'}</td>
                    <td>{item.section || '—'}</td>
                    <td>{item.school_year || '—'}</td>
                    <td><Badge color="indigo">{item.students_count} élève(s)</Badge></td>
                    <td>{item.observations_count}</td>
                    <td className="right">
                      <div className="row-actions">
                        <Link className="icon-button" to={`/students?class_id=${item.id}`} title="Voir les élèves"><Eye size={17} /></Link>
                        <button className="icon-button" onClick={() => setForm({ ...item })} title="Modifier"><Pencil size={16} /></button>
                        <button className="icon-button danger" onClick={() => setToDelete(item)} title="Supprimer"><Trash2 size={16} /></button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : <EmptyState icon={GraduationCap} title={search ? 'Aucune classe trouvée' : 'Aucune classe'} description={search ? 'Essayez un autre terme de recherche.' : 'Créez une classe ou importez une liste PDF.'} />}
      </Card>

      <Modal
        open={Boolean(form)}
        onClose={() => setForm(null)}
        title={form?.id ? 'Modifier la classe' : 'Nouvelle classe'}
        subtitle="Les informations de la classe seront utilisées dans les rapports."
        footer={<><button className="btn btn-ghost" onClick={() => setForm(null)}>Annuler</button><button className="btn btn-primary" onClick={saveClass} disabled={saving}>{saving ? 'Enregistrement...' : 'Enregistrer'}</button></>}
      >
        {form && <form className="form-grid" onSubmit={saveClass}>
          <Field label="Nom de la classe" required><input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} placeholder="ex. 1AP-1" required /></Field>
          <Field label="Niveau"><input value={form.level || ''} onChange={(e) => setForm({ ...form, level: e.target.value })} placeholder="ex. 1AP" /></Field>
          <Field label="Section"><input value={form.section || ''} onChange={(e) => setForm({ ...form, section: e.target.value })} placeholder="ex. 1" /></Field>
          <Field label="Année scolaire"><input value={form.school_year || ''} onChange={(e) => setForm({ ...form, school_year: e.target.value })} placeholder="2026/2027" /></Field>
          <Field label="Notes" hint="Facultatif"><textarea rows="3" value={form.notes || ''} onChange={(e) => setForm({ ...form, notes: e.target.value })} /></Field>
        </form>}
      </Modal>

      <ConfirmDialog
        open={Boolean(toDelete)}
        onClose={() => setToDelete(null)}
        onConfirm={deleteClass}
        loading={deleting}
        title="Supprimer cette classe ?"
        message={`La classe « ${toDelete?.name} » sera supprimée. Les élèves et leurs observations seront conservés sans classe.`}
      />

      <Modal
        open={importOpen}
        onClose={closeImport}
        title="Importer une liste d'élèves (PDF)"
        subtitle="Les données extraites sont toujours vérifiées avant enregistrement."
        size="xl"
        footer={
          preview ? (
            <>
              <span className="modal-info">{rows.filter((r) => r.selected).length} élève(s) sélectionné(s)</span>
              <button className="btn btn-ghost" onClick={closeImport}>Annuler</button>
              <button className="btn btn-primary" onClick={commitImport} disabled={committing}>
                {committing ? <Loader2 className="spin" size={17} /> : <UploadCloud size={17} />} Valider l'import
              </button>
            </>
          ) : null
        }
      >
        {!preview ? (
          <div className="upload-zone">
            <div className="upload-icon"><FileUp size={30} /></div>
            <h3>Sélectionnez le fichier PDF</h3>
            <p>Les noms, prénoms et numéros présents sont extraits automatiquement. Aucune donnée n'est enregistrée avant validation.</p>
            <input type="file" accept="application/pdf,.pdf" id="pdf-upload" onChange={(e) => setFile(e.target.files?.[0] || null)} />
            <label htmlFor="pdf-upload" className="btn btn-soft">{file ? file.name : 'Choisir un fichier PDF'}</label>
            <button className="btn btn-primary" onClick={uploadPreview} disabled={!file || previewing}>
              {previewing ? <Loader2 className="spin" size={17} /> : <Eye size={17} />} Prévisualiser les données
            </button>
          </div>
        ) : (
          <div className="import-preview">
            <div className="import-summary">
              <Badge color="indigo">{preview.total} détectés</Badge>
              <Badge color="amber">{preview.duplicates} doublons</Badge>
              <Badge color="green">{rows.filter((r) => r.selected).length} à importer</Badge>
              <span><Users size={15} /> {preview.filename}</span>
              {preview.school_year && <span>{preview.school_year}</span>}
            </div>
            {!rows.length ? <EmptyState title="Aucun élève détecté" /> : (
              <div className="table-scroll import-table-scroll">
                <table className="data-table compact">
                  <thead><tr><th></th><th>Nom</th><th>Prénom</th><th>Numéro</th><th>Classe</th><th>État</th></tr></thead>
                  <tbody>
                    {rows.map((row, index) => (
                      <tr key={index} className={row.selected ? '' : 'row-muted'}>
                        <td><input type="checkbox" checked={row.selected} onChange={(e) => toggleRow(index, e.target.checked)} /></td>
                        <td><input className="cell-input" value={row.last_name} onChange={(e) => updateRow(index, 'last_name', e.target.value)} /></td>
                        <td><input className="cell-input" value={row.first_name} onChange={(e) => updateRow(index, 'first_name', e.target.value)} /></td>
                        <td><input className="cell-input" placeholder="—" value={row.student_number || ''} onChange={(e) => updateRow(index, 'student_number', e.target.value)} /></td>
                        <td>
                          <select className="cell-input" value={row.class_id || ''} onChange={(e) => updateRow(index, 'class_id', e.target.value ? Number(e.target.value) : null)}>
                            {!row.class_id && <option value="">{row.class_name} (nouvelle)</option>}
                            {classes.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                          </select>
                        </td>
                        <td>{row.duplicate ? <Badge color="amber">Doublon</Badge> : row.confidence === 'low' ? <Badge color="rose">À vérifier</Badge> : <Badge color="green">Valide</Badge>}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        )}
      </Modal>
    </div>
  )
}
