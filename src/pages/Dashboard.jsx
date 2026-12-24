// src/pages/Dashboard.jsx
import { Navigate } from 'react-router-dom';
import { useAuth } from '../context/useAuth';
import FacultyDashboard from './Faculty/FacultyDashboard';
import HODDashboard from './HOD/HODDashboard';
import AdminDashboard from './Admin/AdminDashboard';

export default function Dashboard() {
  const { user } = useAuth();
  if (!user) return null;
  if (user.role === 'FACULTY') return <FacultyDashboard />;
  if (user.role === 'HOD')     return <Navigate to="/content" replace />;
  if (user.role === 'ADMIN')   return <AdminDashboard />;
  return null;
}
