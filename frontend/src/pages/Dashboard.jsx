import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import {
  ArrowRight, BarChart3, BookOpen, CalendarDays, ClipboardList, GraduationCap,
  Plus, TrendingUp, Upload, Users,
} from 'lucide-react'
import {
  Bar, BarChart, Cell, Pie, PieChart, ResponsiveContainer, Tooltip, XAxis, YAxis,
} from 'recharts'
import { api } from '../api/client'
import { Card, CategoryBadge, EmptyState, formatDate, PageHeader, Spinner } from '../components/ui'

const PIE_COLORS = ['#4f46e5', '#06b6d4', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#3b82f6', '#f97316', '#64748b']

export default function Dashboard() {
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    api.get('/dashboard').then(setData).catch(() => {}).finally(() => setLoading(false))
  }, [])

  if (loading) return <Spinner />
  if (!data) return <EmptyState title="Impossible de charger le tableau de bord" description="Vérifiez la connexion au serveur." />

  const { stats, recent_observations: recent, by_category, monthly, top_classes } = data

  const cards = [
    { label: 'Élèves', value: stats.students, icon: Users, tone: 'indigo', detail: 'Dossiers enregistrés', to: '/students' },
    { label: 'Classes', value: stats.classes, icon: GraduationCap, tone: 'violet', detail: 'Groupes actifs', to: '/classes' },
    { label: 'Observations', value: stats.observations, icon: ClipboardList, tone: 'teal', detail: 'Historique cumulé', to: '/observations' },
    { label: 'Observations récentes', value: stats.recent_observations, icon: TrendingUp, tone: 'amber', detail: '30 derniers jours', to: '/observations' },
  ]

  return (
    <div className="page dashboard-page">
      <PageHeader
        title="Tableau de bord"
        description="Vue d'ensemble de votre établissement et de l'activité récente."
        actions={
          <>
            <Link className="btn btn-ghost" to="/classes?import=1"><Upload size={17} /> Importer une liste</Link>
            <Link className="btn btn-primary" to="/observations?add=1"><Plus size={17} /> Nouvelle observation</Link>
          </>
        }
      />

      <div className="stats-grid">
        {cards.map(({ label, value, icon: Icon, tone, detail, to }) => (
          <Link to={to} className={`stat-card stat-${tone}`} key={label}>
            <div className="stat-top">
              <span className="stat-icon"><Icon size={21} /></span>
              <ArrowRight size={16} className="stat-arrow" />
            </div>
            <strong>{value}</strong>
            <span className="stat-label">{label}</span>
            <small>{detail}</small>
          </Link>
        ))}
      </div>

      <div className="dashboard-grid">
        <Card className="chart-card">
          <div className="card-heading">
            <div><h2>Répartition par catégorie</h2><p>Observations enregistrées</p></div>
            <BarChart3 size={19} className="muted-icon" />
          </div>
          {by_category.length ? (
            <div className="chart-row">
              <ResponsiveContainer width="46%" height={210}>
                <PieChart>
                  <Pie data={by_category} dataKey="total" nameKey="category" cx="50%" cy="50%" innerRadius={52} outerRadius={78} paddingAngle={3}>
                    {by_category.map((_, index) => <Cell key={index} fill={PIE_COLORS[index % PIE_COLORS.length]} />)}
                  </Pie>
                  <Tooltip />
                </PieChart>
              </ResponsiveContainer>
              <div className="chart-legend">
                {by_category.map((item, index) => (
                  <div key={item.category}>
                    <span style={{ background: PIE_COLORS[index % PIE_COLORS.length] }} />
                    <span>{item.category}</span>
                    <strong>{item.total}</strong>
                  </div>
                ))}
              </div>
            </div>
          ) : <EmptyState icon={BarChart3} title="Aucune observation" description="Les statistiques apparaîtront après vos premières observations." />}
        </Card>

        <Card className="chart-card">
          <div className="card-heading">
            <div><h2>Activité mensuelle</h2><p>6 derniers mois</p></div>
            <CalendarDays size={19} className="muted-icon" />
          </div>
          <ResponsiveContainer width="100%" height={240}>
            <BarChart data={monthly} margin={{ top: 10, right: 5, left: -25, bottom: 0 }}>
              <XAxis dataKey="label" tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} />
              <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} />
              <Tooltip cursor={{ fill: '#f1f5f9' }} />
              <Bar dataKey="total" name="Observations" fill="#4f46e5" radius={[6, 6, 0, 0]} maxBarSize={32} />
            </BarChart>
          </ResponsiveContainer>
        </Card>
      </div>

      <div className="dashboard-grid bottom-grid">
        <Card>
          <div className="card-heading">
            <div><h2>Dernières observations</h2><p>Historique le plus récent</p></div>
            <Link to="/observations" className="text-link">Tout voir <ArrowRight size={15} /></Link>
          </div>
          {recent.length ? (
            <div className="recent-list">
              {recent.map((obs) => (
                <Link to={`/students/${obs.student_id}`} className="recent-item" key={obs.id}>
                  <span className={`recent-bullet bullet-${(obs.category || '').toLowerCase().replace(/[^a-z]/g, '')}`} />
                  <div className="recent-copy">
                    <strong>{obs.student?.full_name}</strong>
                    <p>{obs.description}</p>
                    <small>{formatDate(obs.observation_date)} · {obs.student?.school_class?.name || 'Sans classe'}</small>
                  </div>
                  <CategoryBadge category={obs.category} />
                </Link>
              ))}
            </div>
          ) : <EmptyState icon={ClipboardList} title="Aucune observation pour le moment" description="Ajoutez une observation depuis la fiche d'un élève." />}
        </Card>

        <Card>
          <div className="card-heading">
            <div><h2>Accès rapide</h2><p>Classes avec le plus d'élèves</p></div>
            <BookOpen size={19} className="muted-icon" />
          </div>
          <div className="quick-list">
            {top_classes.map((item) => (
              <Link to={`/students?class_id=${item.id}`} className="quick-item" key={item.id}>
                <span className="quick-icon"><GraduationCap size={18} /></span>
                <div><strong>{item.name}</strong><small>{item.students_count} élève(s)</small></div>
                <ArrowRight size={16} />
              </Link>
            ))}
            <Link to="/classes" className="quick-item quick-all"><span className="quick-icon"><BookOpen size={18} /></span><div><strong>Voir toutes les classes</strong><small>Gérer les groupes et importer des listes</small></div><ArrowRight size={16} /></Link>
          </div>
        </Card>
      </div>
    </div>
  )
}
