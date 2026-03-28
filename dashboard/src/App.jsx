import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import Layout from './components/Layout';
import LoginPage from './pages/LoginPage';
import DashboardPage from './pages/DashboardPage';
import AnalysesPage from './pages/AnalysesPage';
import AnalysisDetailPage from './pages/AnalysisDetailPage';
import UsersPage from './pages/UsersPage';
import PatternsPage from './pages/PatternsPage';
import AuditLogPage from './pages/AuditLogPage';
import SpecialistsPage from './pages/SpecialistsPage';

function PrivateRoute({ children }) {
  const token = localStorage.getItem('admin_token');
  return token ? children : <Navigate to="/login" />;
}

export default function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/login" element={<LoginPage />} />
        <Route path="/" element={<PrivateRoute><Layout /></PrivateRoute>}>
          <Route index element={<DashboardPage />} />
          <Route path="analyses" element={<AnalysesPage />} />
          <Route path="analyses/:id" element={<AnalysisDetailPage />} />
          <Route path="users" element={<UsersPage />} />
          <Route path="patterns" element={<PatternsPage />} />
          <Route path="audit" element={<AuditLogPage />} />
          <Route path="specialists" element={<SpecialistsPage />} />
        </Route>
      </Routes>
    </BrowserRouter>
  );
}
