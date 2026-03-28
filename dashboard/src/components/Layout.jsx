import { Outlet, NavLink, useNavigate } from 'react-router-dom';
import { LayoutDashboard, FileSearch, Users, Shield, ScrollText, LogOut, ShieldCheck, Heart } from 'lucide-react';

const navItems = [
  { to: '/', icon: LayoutDashboard, label: 'Dashboard' },
  { to: '/analyses', icon: FileSearch, label: 'Analisi' },
  { to: '/users', icon: Users, label: 'Utenti' },
  { to: '/patterns', icon: Shield, label: 'Pattern' },
  { to: '/specialists', icon: Heart, label: 'Specialisti' },
  { to: '/audit', icon: ScrollText, label: 'Audit Log' },
];

export default function Layout() {
  const navigate = useNavigate();
  const admin = JSON.parse(localStorage.getItem('admin_user') || '{}');

  const handleLogout = () => {
    localStorage.removeItem('admin_token');
    localStorage.removeItem('admin_user');
    navigate('/login');
  };

  return (
    <div style={{ display: 'flex', height: '100vh', overflow: 'hidden' }}>
      {/* Sidebar */}
      <aside style={{
        width: 260, minWidth: 260, height: '100vh', position: 'fixed', top: 0, left: 0,
        background: '#1A1425', borderRight: '1px solid #2D2440',
        display: 'flex', flexDirection: 'column', padding: '24px 16px',
        overflowY: 'auto',
      }}>
        {/* Logo */}
        <div style={{ display: 'flex', alignItems: 'center', gap: 10, marginBottom: 40, padding: '0 8px' }}>
          <ShieldCheck size={28} color="#8B5FBF" />
          <span style={{ fontSize: 20, fontWeight: 700, color: '#E8B4F8' }}>Olga</span>
        </div>

        {/* Nav */}
        <nav style={{ flex: 1, display: 'flex', flexDirection: 'column', gap: 4 }}>
          {navItems.map(({ to, icon: Icon, label }) => (
            <NavLink key={to} to={to} end={to === '/'}
              style={({ isActive }) => ({
                display: 'flex', alignItems: 'center', gap: 10, padding: '10px 12px',
                borderRadius: 8, textDecoration: 'none', fontSize: 14, fontWeight: 500,
                color: isActive ? '#E8B4F8' : '#9B8BB0',
                background: isActive ? '#251E33' : 'transparent',
              })}
            >
              <Icon size={18} />
              {label}
            </NavLink>
          ))}
        </nav>

        {/* User + Logout */}
        <div style={{ borderTop: '1px solid #2D2440', paddingTop: 16 }}>
          <div style={{ fontSize: 13, color: '#9B8BB0', marginBottom: 8, padding: '0 8px' }}>
            {admin.name} ({admin.role})
          </div>
          <button onClick={handleLogout} style={{
            display: 'flex', alignItems: 'center', gap: 8, padding: '8px 12px',
            background: 'none', border: 'none', color: '#9B8BB0', cursor: 'pointer',
            fontSize: 13, borderRadius: 8, width: '100%',
          }}>
            <LogOut size={16} /> Esci
          </button>
        </div>
      </aside>

      {/* Content */}
      <main style={{ flex: 1, marginLeft: 260, padding: 32, height: '100vh', overflowY: 'auto' }}>
        <Outlet />
      </main>
    </div>
  );
}
