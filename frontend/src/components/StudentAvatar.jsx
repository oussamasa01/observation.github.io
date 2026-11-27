const DEFAULT_AVATAR = '/default-avatar.svg'

export default function StudentAvatar({ student, size = 'sm', className = '' }) {
  const photo = student?.photo_url || DEFAULT_AVATAR
  const shape = size === 'hero' ? 'student-avatar' : 'avatar avatar-sm'
  const alt = student?.full_name ? `Photo de ${student.full_name}` : 'Photo de l’élève'

  return (
    <span className={`${shape} avatar-photo ${className}`.trim()}>
      <img
        src={photo}
        alt={alt}
        loading="lazy"
        onError={(event) => { event.currentTarget.src = DEFAULT_AVATAR }}
      />
    </span>
  )
}
