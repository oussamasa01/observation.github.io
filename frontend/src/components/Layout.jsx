import { useEffect, useState } from 'react'
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import {
  Bell, BookOpenCheck, ChevronDown, ClipboardList, FileText, GraduationCap,
  LayoutDashboard, LogOut, Menu, Search, Settings, UserCog, Users, X,
} from 'lucide-react'
import { api } from '../api/client'
import { useAuth } from '../context/AuthContext'

const CURRENT_YEAR = new Date().getFullYear()

const buildNav = (role) => [
  { to: '/', label: 'Dashboard', icon: LayoutDashboard, end: true },
  { to: '/classes', label: 'Classes', icon: GraduationCap },
  { to: '/students', label: 'Élèves', icon: Users },
  { to: '/observations', label: 'Observations', icon: ClipboardList },
  { to: '/reports', label: 'Rapports', icon: FileText },
  ...(role === 'admin' ? [{ to: '/users', label: 'Utilisateurs', icon: UserCog }] : []),
  { to: '/settings', label: 'Paramètres', icon: Settings },
]

export default function Layout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [sidebarOpen, setSidebarOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [menuOpen, setMenuOpen] = useState(false)
  const [school, setSchool] = useState({ name: 'Cahier des Observations', subtitle: 'Gestion scolaire' })
  const nav = buildNav(user?.role)

  useEffect(() => {
    api.get('/settings').then((data) => setSchool(data.data)).catch(() => {})
  }, [])

  useEffect(() => {
    setSidebarOpen(false)
    setMenuOpen(false)
  }, [location.pathname])

  const onSearch = (event) => {
    event.preventDefault()
    navigate(query.trim() ? `/students?q=${encodeURIComponent(query.trim())}` : '/students')
  }

  const onLogout = async () => {
    await logout()
    navigate('/login')
  }

  return (
    <div className="app-shell">
      {sidebarOpen && <div className="sidebar-overlay" onClick={() => setSidebarOpen(false)} />}
      <aside className={`sidebar ${sidebarOpen ? 'sidebar-open' : ''}`}>
        <div className="sidebar-brand">
          <div className="brand-mark">
            {school.logo_url ? <img src={school.logo_url} alt="Logo de l'établissement" /> : <BookOpenCheck size={23} />}
          </div>
          <div className="brand-copy">
            <strong>Cahier</strong>
            <span>Observations</span>
          </div>
          <button className="sidebar-close" onClick={() => setSidebarOpen(false)} aria-label="Fermer le menu"><X size={20} /></button>
        </div>

        <div className="sidebar-school">
          <span className="school-dot" />
          <div>
            <strong>{school.name}</strong>
            <small>{school.subtitle || school.academic_year || 'Année scolaire'}</small>
          </div>
        </div>

        <nav className="sidebar-nav">
          <p className="nav-label">MENU PRINCIPAL</p>
          {nav.map(({ to, label, icon: Icon, end }) => (
            <NavLink key={to} to={to} end={end} className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}>
              <Icon size={19} />
              <span>{label}</span>
            </NavLink>
          ))}
        </nav>

        <div className="sidebar-foot">
          <div className="sidebar-help">
            <strong>Besoin d'aide ?</strong>
            <p>Importez vos listes PDF depuis le module Classes.</p>
            <Link to="/classes">Importer une liste →</Link>
          </div>
          <div className="sidebar-version">v1.0 · © {CURRENT_YEAR}</div>
        </div>
      </aside>

      <div className="main-area">
        <header className="topbar">
          <button className="icon-button menu-button" onClick={() => setSidebarOpen(true)} aria-label="Ouvrir le menu"><Menu size={21} /></button>
          <form className="global-search" onSubmit={onSearch}>
            <Search size={18} />
            <input value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Rechercher un élève, une classe..." aria-label="Recherche globale" />
            <kbd>Entrée</kbd>
          </form>
          <div className="topbar-actions">
            <Link to="/observations" className="icon-button notification-button" aria-label="Observations">
              <Bell size={19} /><span className="notification-dot" />
            </Link>
            <div className="account-wrap">
              <button className="account-button" onClick={() => setMenuOpen(!menuOpen)}>
                <span className="avatar">{user?.name?.slice(0, 1)?.toUpperCase() || 'A'}</span>
                <span className="account-name">{user?.name || 'Compte'}</span>
                <ChevronDown size={15} />
              </button>
              {menuOpen && (
                <div className="account-menu">
                  <div className="account-menu-head">
                    <strong>{user?.name}</strong>
                    <small>{user?.email}</small>
                  </div>
                  {user?.role === 'admin' && <Link to="/users"><UserCog size={16} /> Utilisateurs</Link>}
                  <Link to="/settings"><Settings size={16} /> Paramètres</Link>
                  <button onClick={onLogout}><LogOut size={16} /> Déconnexion</button>
                </div>
              )}
            </div>
          </div>
        </header>
        <main className="page-content"><Outlet /></main>
      </div>
    </div>
  )
}
