import { Routes, Route } from 'react-router-dom'
import NotesDashboard from '../pages/NotesDashboard'

export default function AppRoutes({ darkMode, onToggleDarkMode }) {
  return (
    <Routes>
      <Route
        path="/"
        element={
          <NotesDashboard darkMode={darkMode} onToggleDarkMode={onToggleDarkMode} />
        }
      />
    </Routes>
  )
}
