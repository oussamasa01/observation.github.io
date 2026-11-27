import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { CalendarRange, FileDown, FileText, GraduationCap, Info, Tag, UserRound } from 'lucide-react'
import { api } from '../api/client'
import StudentPicker from '../components/StudentPicker'
import { Card, CATEGORIES, Field, PageHeader } from '../components/ui'
import { useToast } from '../context/ToastContext'

const TYPES = [
  { key: 'student', label: 'Élève', description: 'Fiche individuelle avec tout l\'historique', icon: UserRound },
  { key: 'class', label: 'Classe', description: 'Effectif et observations de la classe', icon: GraduationCap },
  { key: 'period', label: 'Période', description: 'Observations entre deux dates', icon: CalendarRange },
  { key: 'category', label: 'Catégorie', description: 'Observations filtrées par catégorie', icon: Tag },
]

export default function Reports() {
  const { show } = useToast()
  const [type, setType] = useState('student')
  const [classes, setClasses] = useState([])
  const [student, setStudent] = useState(null)
  const [classId, setClassId] = useState('')
  const [category, setCategory] = useState('')
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const [generating, setGenerating] = useState(false)

  useEffect(() => {
    api.get('/classes').then((res) => setClasses(res.data)).catch(() => {})
  }, [])

  const canGenerate = type === 'student' ? student?.id : type === 'class' ? classId : type === 'category' ? Boolean(category) : true

  const generate = async () => {
    setGenerating(true)
    try {
      if (type === 'student') {
        await api.download(`/reports/student/${student.id}`, {}, `rapport-${student.last_name}.pdf`)
      } else if (type === 'class') {
        const selected = classes.find((c) => c.id === Number(classId))
        await api.download(`/reports/class/${classId}`, {}, `rapport-classe-${selected?.name || classId}.pdf`)
      } else {
        const params = type === 'category' ? { category, from, to } : { from, to }
        await api.download('/reports/observations', params, `rapport-${type}.pdf`)
      }
      show('Rapport PDF généré et ouvert dans un nouvel onglet.')
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setGenerating(false)
    }
  }

  return (
    <div className="page">
      <PageHeader title="Rapports & exportation" description="Générez des documents PDF professionnels, prêts à imprimer en A4." />

      <div className="report-types">
        {TYPES.map(({ key, label, description, icon: Icon }) => (
          <button key={key} className={`report-type ${type === key ? 'active' : ''}`} onClick={() => setType(key)}>
            <span className="report-type-icon"><Icon size={21} /></span>
            <strong>{label}</strong>
            <small>{description}</small>
          </button>
        ))}
      </div>

      <div className="report-layout">
        <Card className="report-form-card">
          <div className="card-heading"><div><h2>Configuration du rapport</h2><p>Choisissez les critères puis générez le document.</p></div><FileText size={19} className="muted-icon" /></div>

          {type === 'student' && (
            <div className="form-grid single">
              <Field label="Élève" required hint="Recherchez par nom ou prénom">
                <StudentPicker value={student?.id} label={student?.full_name} onChange={setStudent} />
              </Field>
            </div>
          )}

          {type === 'class' && (
            <div className="form-grid single">
              <Field label="Classe" required>
                <select value={classId} onChange={(e) => setClassId(e.target.value)}>
                  <option value="">Sélectionnez une classe</option>
                  {classes.map((c) => <option key={c.id} value={c.id}>{c.name} · {c.students_count} élève(s)</option>)}
                </select>
              </Field>
            </div>
          )}

          {type === 'category' && (
            <div className="form-grid single">
              <Field label="Catégorie" required>
                <select value={category} onChange={(e) => setCategory(e.target.value)}>
                  <option value="">Sélectionnez une catégorie</option>
                  {CATEGORIES.map((c) => <option key={c}>{c}</option>)}
                </select>
              </Field>
            </div>
          )}

          {(type === 'period' || type === 'category') && (
            <div className="form-grid two">
              <Field label="Du" hint="Facultatif"><input type="date" value={from} onChange={(e) => setFrom(e.target.value)} /></Field>
              <Field label="Au" hint="Facultatif"><input type="date" value={to} onChange={(e) => setTo(e.target.value)} /></Field>
            </div>
          )}

          <div className="report-actions">
            <button className="btn btn-primary" onClick={generate} disabled={!canGenerate || generating}>
              <FileDown size={18} /> {generating ? 'Génération...' : 'Générer le PDF'}
            </button>
          </div>
        </Card>

        <Card className="report-info-card">
          <div className="info-head"><Info size={19} /><strong>Votre document contiendra</strong></div>
          <ul>
            <li>Logo et nom de l'établissement</li>
            <li>Titre et informations de la sélection</li>
            <li>Tableau détaillé des observations</li>
            <li>Répartition par catégorie</li>
            <li>Pied de page avec numérotation</li>
          </ul>
          <div className="info-foot">
            Format A4 portrait · Police lisible · Impression optimisée
          </div>
          <p className="info-hint">Personnalisez le logo et les coordonnées de l'établissement dans <Link to="/settings">Paramètres</Link>.</p>
        </Card>
      </div>
    </div>
  )
}
