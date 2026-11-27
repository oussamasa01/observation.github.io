import { useCallback, useEffect, useState } from 'react'
import { KeyRound, Plus, ShieldCheck, Trash2, UserCog } from 'lucide-react'
import { api } from '../api/client'
import Modal from '../components/Modal'
import {
  Badge, Card, ConfirmDialog, EmptyState, Field, PageHeader, Spinner, formatDate,
} from '../components/ui'
import { useToast } from '../context/ToastContext'

const emptyForm = { name: '', email: '', password: '', password_confirmation: '' }

export default function Users() {
  const { show } = useToast()
  const [users, setUsers] = useState([])
  const [loading, setLoading] = useState(true)
  const [form, setForm] = useState(null)
  const [saving, setSaving] = useState(false)
  const [toDelete, setToDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const load = useCallback(() => api.get('/users')
    .then((data) => setUsers(data.data))
    .catch((err) => show(err.message, 'error')), [show])

  useEffect(() => {
    load().finally(() => setLoading(false))
  }, [load])

  const save = async (event) => {
    event?.preventDefault()
    setSaving(true)
    try {
      const result = await api.post('/users', form)
      show(result.message || 'Compte enseignant créé avec succès.')
      setForm(null)
      await load()
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setSaving(false)
    }
  }

  const remove = async () => {
    setDeleting(true)
    try {
      const result = await api.delete(`/users/${toDelete.id}`)
      show(result.message)
      setToDelete(null)
      await load()
    } catch (err) {
      show(err.message, 'error')
    } finally {
      setDeleting(false)
    }
  }

  return (
    <>
      <PageHeader
        title="Utilisateurs"
        description="Créez et gérez les comptes d'accès des enseignants."
        actions={<button className="btn btn-primary" onClick={() => setForm({ ...emptyForm })}><Plus size={17} /> Nouveau enseignant</button>}
      />

      <Card className="table-card">
        {loading ? <Spinner /> : users.length ? (
          <div className="table-scroll">
            <table className="data-table">
              <thead>
                <tr>
                  <th>Utilisateur</th>
                  <th>Rôle</th>
                  <th>E-mail</th>
                  <th>Créé le</th>
                  <th className="right">Actions</th>
                </tr>
              </thead>
              <tbody>
                {users.map((item) => (
                  <tr key={item.id}>
                    <td>
                      <div className="cell-title">
                        <span className="cell-icon">{item.role === 'admin' ? <ShieldCheck size={16} /> : <UserCog size={16} />}</span>
                        <strong>{item.name}</strong>
                        {item.is_current && <Badge color="slate">Vous</Badge>}
                      </div>
                    </td>
                    <td><Badge color={item.role === 'admin' ? 'violet' : 'blue'}>{item.role === 'admin' ? 'Administrateur' : 'Enseignant'}</Badge></td>
                    <td>{item.email}</td>
                    <td>{formatDate(item.created_at)}</td>
                    <td className="right">
                      {item.can_delete ? (
                        <button className="icon-button danger" onClick={() => setToDelete(item)} title="Supprimer le compte"><Trash2 size={16} /></button>
                      ) : <span className="muted">—</span>}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : <EmptyState icon={UserCog} title="Aucun utilisateur" description="Créez un compte enseignant pour commencer." />}
      </Card>

      <Modal
        open={Boolean(form)}
        onClose={() => setForm(null)}
        title="Nouveau compte enseignant"
        subtitle="L'enseignant pourra se connecter avec l'e-mail et le mot de passe définis ici."
        footer={
          <>
            <button className="btn btn-ghost" onClick={() => setForm(null)}>Annuler</button>
            <button className="btn btn-primary" onClick={save} disabled={saving}>
              {saving ? 'Création...' : 'Créer le compte'}
            </button>
          </>
        }
      >
        {form && (
          <form className="form-grid single" onSubmit={save}>
            <Field label="Nom complet" required>
              <input autoFocus value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} placeholder="ex. Fatima Alami" required />
            </Field>
            <Field label="Adresse e-mail" required hint="Elle servira d'identifiant de connexion.">
              <input type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} placeholder="prenom@ecole.ma" required />
            </Field>
            <Field label="Mot de passe" required hint="8 caractères minimum.">
              <input type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} placeholder="••••••••" minLength={8} required />
            </Field>
            <Field label="Confirmer le mot de passe" required>
              <input type="password" value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} placeholder="••••••••" minLength={8} required />
            </Field>
            <div className="form-note"><KeyRound size={16} /><span>Le compte créé aura le rôle <strong>Enseignant</strong>. Les droits d'administration ne peuvent pas être attribués depuis cet écran.</span></div>
          </form>
        )}
      </Modal>

      <ConfirmDialog
        open={Boolean(toDelete)}
        onClose={() => setToDelete(null)}
        onConfirm={remove}
        title="Supprimer le compte"
        message={`Le compte de ${toDelete?.name || ''} sera supprimé. Ses observations resteront associées aux élèves.`}
        loading={deleting}
      />
    </>
  )
}
