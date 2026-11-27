import { useEffect, useRef, useState } from 'react'
import { Search } from 'lucide-react'
import { api } from '../api/client'
import StudentAvatar from './StudentAvatar'

export default function StudentPicker({ value, label, onChange }) {
  const [query, setQuery] = useState(label || '')
  const [results, setResults] = useState([])
  const [open, setOpen] = useState(false)
  const wrapper = useRef(null)

  useEffect(() => {
    if (!open) return
    const timeout = setTimeout(() => {
      api.get('/students', { q: query, per_page: 20 })
        .then((data) => setResults(data.data))
        .catch(() => {})
    }, 200)
    return () => clearTimeout(timeout)
  }, [query, open])

  useEffect(() => {
    const close = (event) => {
      if (wrapper.current && !wrapper.current.contains(event.target)) setOpen(false)
    }
    document.addEventListener('mousedown', close)
    return () => document.removeEventListener('mousedown', close)
  }, [])

  return (
    <div className="student-picker" ref={wrapper}>
      <div className="search-field picker-input">
        <Search size={16} />
        <input
          value={query}
          onFocus={() => setOpen(true)}
          onChange={(e) => { setQuery(e.target.value); onChange({ id: null, full_name: e.target.value }) }}
          placeholder="Rechercher un élève..."
          autoComplete="off"
        />
      </div>
      {open && (
        <div className="picker-menu">
          {results.length ? results.map((student) => (
            <button
              type="button"
              key={student.id}
              className={value === student.id ? 'selected' : ''}
              onClick={() => {
                onChange(student)
                setQuery(student.full_name)
                setOpen(false)
              }}
            >
              <StudentAvatar student={student} />
              <span><strong>{student.full_name}</strong><small>{student.school_class?.name || 'Sans classe'}</small></span>
            </button>
          )) : <p className="picker-empty">Aucun élève trouvé</p>}
        </div>
      )}
    </div>
  )
}
