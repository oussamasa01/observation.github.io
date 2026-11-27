import { useState } from 'react'
import { Navigate, useNavigate } from 'react-router-dom'
import { ArrowRight, BookOpenCheck, ClipboardCheck, LockKeyhole, Mail, ShieldCheck, Sparkles } from 'lucide-react'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'

const CURRENT_YEAR = new Date().getFullYear()

export default function Login() {
  const { user, login } = useAuth()
  const { show } = useToast()
  const navigate = useNavigate()
  const [email, setEmail] = useState('admin@ecole.ma')
  const [password, setPassword] = useState('admin12345')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')

  if (user) return <Navigate to="/" replace />

  const submit = async (event) => {
    event.preventDefault()
    setLoading(true)
    setError('')
    try {
      await login(email, password)
      show('Bienvenue dans votre espace de gestion.')
      navigate('/')
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="login-page">
      <div className="login-visual">
        <div className="login-visual-inner">
          <div className="login-logo"><img src="/logo.png" alt="Logo AL BADIL ATTARBAOUI" /><span>Cahier <em>des observations</em></span></div>
          <div className="login-visual-copy">
            <span className="pill"><Sparkles size={14} /> Digitalisez votre suivi pédagogique</span>
            <h1>Le cahier d'observations, <em>modernisé.</em></h1>
            <p>Centralisez les classes, les élèves et leurs observations dans une seule application claire, rapide et sécurisée.</p>
            <ul>
              <li><ClipboardCheck size={18} /> Observations en quelques clics</li>
              <li><ShieldCheck size={18} /> Historique complet et sécurisé</li>
              <li><BookOpenCheck size={18} /> Rapports PDF prêts à imprimer</li>
            </ul>
          </div>
          <div className="login-visual-foot">AL BADIL ATTARBAOUI · Maternelle-Primaire</div>
        </div>
      </div>

      <div className="login-form-side">
        <form className="login-card" onSubmit={submit}>
          <h2>Connexion</h2>
          <p>Accédez à votre espace de gestion scolaire.</p>

          <label className="field">
            <span className="field-label">Adresse e-mail</span>
            <div className="input-icon"><Mail size={17} /><input type="email" value={email} onChange={(e) => setEmail(e.target.value)} placeholder="vous@ecole.ma" required /></div>
          </label>
          <label className="field">
            <span className="field-label">Mot de passe</span>
            <div className="input-icon"><LockKeyhole size={17} /><input type="password" value={password} onChange={(e) => setPassword(e.target.value)} placeholder="••••••••" required /></div>
          </label>

          {error && <div className="alert alert-error">{error}</div>}

          <button className="btn btn-primary btn-block" type="submit" disabled={loading}>
            {loading ? 'Connexion en cours...' : 'Se connecter'} <ArrowRight size={17} />
          </button>

          <div className="login-hint">
            Compte administrateur initial : <strong>admin@ecole.ma</strong> / <strong>admin12345</strong>
          </div>
        </form>
        <p className="login-copyright">© {CURRENT_YEAR} Cahier des Observations · Tous droits réservés</p>
      </div>
    </div>
  )
}
