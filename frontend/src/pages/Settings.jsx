import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { Building2, ImagePlus, Palette, Save, Trash2, UserCog } from 'lucide-react'
import { api } from '../api/client'
import { Card, Field, PageHeader, Spinner } from '../components/ui'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'

export default function Settings() {
  const { show } = useToast()
  const { user } = useAuth()
  const [settings, setSettings] = useState(null)
  const [logoFile, setLogoFile] = useState(null)
  const [removeLogo, setRemoveLogo] = useState(false)
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    api.get('/settings').then((res) => setSettings(res.data)).catch((err) => show(err.message, 'error'))
  }, [])

  const update = (key, value) => setSettings((current) => ({ ...current, [key]: value }))

  const save = async (event) => {
    event.preventDefault()
    setSaving(true)
    try {
      let result
      if (logoFile || removeLogo) {
        const fd = new FormData()
        Object.entries(settings).forEach(([key, value]) => {
          if (key !== 'logo_url' && value !== null) fd.append(key, value)
        })
        if (logoFile) fd.append('logo', logoFile)
        if (removeLogo) fd.append('remove_logo', '1')
        result = await api.upload('/settings', fd)
      } else {
        const { logo_url: _logoUrl, ...payload } = settings
        result = await api.post('/settings', payload)
      }
      setSettings(result.data)
      setLogoFile(null)
      setRemoveLogo(false)
      show(result.message || 'Paramètres enregistrés.')
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setSaving(false)
    }
  }

  if (!settings) return <Spinner />

  const preview = logoFile ? URL.createObjectURL(logoFile) : removeLogo ? null : settings.logo_url

  return (
    <div className="page">
      <PageHeader title="Paramètres" description="Identité visuelle de l'établissement et préférences de l'application." />

      <form className="settings-layout" onSubmit={save}>
        <Card>
          <div className="card-heading"><div><h2>Identité de l'établissement</h2><p>Ces informations apparaissent sur les rapports PDF.</p></div><Building2 size={19} className="muted-icon" /></div>
          <div className="form-grid two">
            <Field label="Nom de l'établissement" required><input value={settings.school_name} onChange={(e) => update('school_name', e.target.value)} required /></Field>
            <Field label="Sous-titre"><input value={settings.school_subtitle || ''} onChange={(e) => update('school_subtitle', e.target.value)} placeholder="Maternelle-Primaire" /></Field>
            <Field label="Année scolaire"><input value={settings.academic_year || ''} onChange={(e) => update('academic_year', e.target.value)} placeholder="2026/2027" /></Field>
            <Field label="Téléphone"><input value={settings.phone || ''} onChange={(e) => update('phone', e.target.value)} placeholder="..." /></Field>
            <Field label="Adresse"><input value={settings.address || ''} onChange={(e) => update('address', e.target.value)} placeholder="Ville, pays" /></Field>
            <Field label="E-mail de contact"><input type="email" value={settings.email || ''} onChange={(e) => update('email', e.target.value)} placeholder="contact@ecole.ma" /></Field>
          </div>
        </Card>

        <div className="settings-two">
          <Card>
            <div className="card-heading"><div><h2>Logo</h2><p>Format PNG ou JPG, 2 Mo maximum.</p></div><ImagePlus size={19} className="muted-icon" /></div>
            <div className="logo-upload">
              <div className="logo-preview">
                {preview ? <img src={preview} alt="Logo de l'établissement" /> : <ImagePlus size={30} />}
              </div>
              <div>
                <label htmlFor="logo-input" className="btn btn-soft"><ImagePlus size={16} /> Choisir une image</label>
                <input id="logo-input" type="file" accept="image/png,image/jpeg,image/webp" hidden onChange={(e) => { setLogoFile(e.target.files?.[0] || null); setRemoveLogo(false) }} />
                {settings.logo_url && !logoFile && <button type="button" className="btn btn-ghost-danger" onClick={() => setRemoveLogo(true)}><Trash2 size={15} /> Retirer le logo</button>}
                {logoFile && <p className="file-name">{logoFile.name}</p>}
              </div>
            </div>
          </Card>

          <Card>
            <div className="card-heading"><div><h2>Couleur d'accent</h2><p>Utilisée dans les en-têtes des rapports.</p></div><Palette size={19} className="muted-icon" /></div>
            <div className="color-picker">
              <input type="color" value={settings.primary_color || '#4F46E5'} onChange={(e) => update('primary_color', e.target.value)} />
              <input value={settings.primary_color || ''} onChange={(e) => update('primary_color', e.target.value)} />
            </div>
            <div className="color-presets">
              {['#4F46E5', '#0EA5E9', '#059669', '#D97706', '#DB2777'].map((color) => (
                <button type="button" key={color} style={{ background: color }} className={settings.primary_color === color ? 'selected' : ''} onClick={() => update('primary_color', color)} aria-label={color} />
              ))}
            </div>
          </Card>
        </div>

        <Card>
          <div className="card-heading"><div><h2>Compte connecté</h2><p>Informations de la session actuelle.</p></div></div>
          <div className="account-info">
            <span className="avatar">{user?.name?.slice(0, 1)}</span>
            <div><strong>{user?.name}</strong><small>{user?.email} · {user?.role}</small></div>
          </div>
          {user?.role === 'admin' && <Link className="btn btn-soft settings-users-link" to="/users"><UserCog size={16} /> Gérer les comptes enseignants</Link>}
        </Card>

        <div className="settings-save"><button className="btn btn-primary" type="submit" disabled={saving}><Save size={17} /> {saving ? 'Enregistrement...' : 'Enregistrer les paramètres'}</button></div>
      </form>
    </div>
  )
}
