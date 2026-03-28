import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { auth } from '../api/endpoints';
import { ShieldCheck } from 'lucide-react';

export default function LoginPage() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const navigate = useNavigate();

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const { data } = await auth.login(email, password);
      localStorage.setItem('admin_token', data.token);
      localStorage.setItem('admin_user', JSON.stringify(data.admin));
      navigate('/');
    } catch (err) {
      setError(err.response?.data?.message || 'Errore di connessione');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div style={{
      minHeight: '100vh', display: 'flex', alignItems: 'center', justifyContent: 'center',
      background: 'linear-gradient(135deg, #0F0B1A 0%, #1A1030 50%, #0F0B1A 100%)',
    }}>
      <div style={{
        width: 380, padding: 40, borderRadius: 16,
        background: 'rgba(26, 20, 37, 0.9)', border: '1px solid #2D2440',
        boxShadow: '0 20px 60px rgba(108, 63, 160, 0.15)',
      }}>
        <div style={{ textAlign: 'center', marginBottom: 32 }}>
          <ShieldCheck size={48} color="#8B5FBF" style={{ marginBottom: 12 }} />
          <h1 style={{ fontSize: 24, fontWeight: 700, color: '#E8B4F8', margin: 0 }}>SafeChat AI</h1>
          <p style={{ fontSize: 13, color: '#9B8BB0', marginTop: 4 }}>Admin Dashboard</p>
        </div>

        <form onSubmit={handleSubmit}>
          {error && (
            <div style={{
              padding: '10px 14px', borderRadius: 8, marginBottom: 16,
              background: 'rgba(239, 68, 68, 0.1)', border: '1px solid rgba(239, 68, 68, 0.3)',
              color: '#EF4444', fontSize: 13,
            }}>{error}</div>
          )}
          <div style={{ marginBottom: 16 }}>
            <label style={{ display: 'block', fontSize: 13, color: '#9B8BB0', marginBottom: 6 }}>Email</label>
            <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} required
              style={{
                width: '100%', padding: '10px 14px', borderRadius: 8, fontSize: 14,
                background: '#251E33', border: '1px solid #2D2440', color: '#E8E0F0',
                outline: 'none', boxSizing: 'border-box',
              }}
              placeholder="admin@safechat.ai"
            />
          </div>
          <div style={{ marginBottom: 24 }}>
            <label style={{ display: 'block', fontSize: 13, color: '#9B8BB0', marginBottom: 6 }}>Password</label>
            <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} required
              style={{
                width: '100%', padding: '10px 14px', borderRadius: 8, fontSize: 14,
                background: '#251E33', border: '1px solid #2D2440', color: '#E8E0F0',
                outline: 'none', boxSizing: 'border-box',
              }}
              placeholder="••••••••"
            />
          </div>
          <button type="submit" disabled={loading} style={{
            width: '100%', padding: '12px', borderRadius: 8, border: 'none',
            background: loading ? '#4A2670' : 'linear-gradient(135deg, #6C3FA0, #8B5FBF)',
            color: '#fff', fontSize: 14, fontWeight: 600, cursor: loading ? 'wait' : 'pointer',
          }}>
            {loading ? 'Accesso...' : 'Accedi'}
          </button>
        </form>
      </div>
    </div>
  );
}
