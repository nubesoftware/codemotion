import { useState, useEffect } from 'react';
import { users } from '../api/endpoints';
import { ShieldOff, ShieldCheck } from 'lucide-react';

export default function UsersPage() {
  const [data, setData] = useState({ data: [], current_page: 1, last_page: 1 });
  const [page, setPage] = useState(1);
  const [blocking, setBlocking] = useState(null);

  const load = () => {
    users.list({ page }).then(r => setData(r.data));
  };

  useEffect(() => { load(); }, [page]);

  const handleBlock = async (id) => {
    setBlocking(id);
    try {
      await users.block(id);
      load();
    } catch (err) {
      console.error('Errore nel blocco utente:', err);
    } finally {
      setBlocking(null);
    }
  };

  return (
    <div>
      <h1 style={{ fontSize: 24, fontWeight: 700, marginBottom: 24 }}>Utenti</h1>

      <div style={{ background: '#1A1425', border: '1px solid #2D2440', borderRadius: 12, overflow: 'hidden' }}>
        <table style={{ width: '100%', borderCollapse: 'collapse' }}>
          <thead>
            <tr style={{ borderBottom: '1px solid #2D2440' }}>
              {['ID', 'User Key', 'Analisi', 'Ultimo accesso', 'Stato', 'Azioni'].map(h => (
                <th key={h} style={{ padding: '12px 16px', textAlign: 'left', fontSize: 12, color: '#9B8BB0', fontWeight: 600 }}>{h}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {data.data.map(u => (
              <tr key={u.id} style={{ borderBottom: '1px solid #2D2440' }}>
                <td style={{ padding: '12px 16px', fontSize: 13 }}>#{u.id}</td>
                <td style={{ padding: '12px 16px', fontSize: 13, fontFamily: 'monospace', color: '#9B8BB0' }}>
                  {u.user_key?.slice(0, 12)}...
                </td>
                <td style={{ padding: '12px 16px', fontSize: 13 }}>{u.analyses_count ?? 0}</td>
                <td style={{ padding: '12px 16px', fontSize: 12, color: '#9B8BB0' }}>
                  {u.last_active_at ? new Date(u.last_active_at).toLocaleString('it') : 'Mai'}
                </td>
                <td style={{ padding: '12px 16px' }}>
                  <span style={{
                    fontSize: 12, padding: '3px 8px', borderRadius: 6,
                    background: u.is_blocked ? '#7F1D1D' : '#065F46',
                    color: u.is_blocked ? '#FCA5A5' : '#6EE7B7',
                  }}>
                    {u.is_blocked ? 'Bloccato' : 'Attivo'}
                  </span>
                </td>
                <td style={{ padding: '12px 16px' }}>
                  <button
                    onClick={() => handleBlock(u.id)}
                    disabled={blocking === u.id}
                    style={{
                      display: 'flex', alignItems: 'center', gap: 6, padding: '6px 12px',
                      borderRadius: 6, border: '1px solid',
                      borderColor: u.is_blocked ? '#065F46' : '#7F1D1D',
                      background: u.is_blocked ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)',
                      color: u.is_blocked ? '#10B981' : '#EF4444',
                      cursor: blocking === u.id ? 'wait' : 'pointer', fontSize: 12, fontWeight: 500,
                    }}
                  >
                    {u.is_blocked ? <ShieldCheck size={14} /> : <ShieldOff size={14} />}
                    {u.is_blocked ? 'Sblocca' : 'Blocca'}
                  </button>
                </td>
              </tr>
            ))}
            {data.data.length === 0 && (
              <tr><td colSpan={6} style={{ padding: 40, textAlign: 'center', color: '#9B8BB0' }}>Nessun utente trovato</td></tr>
            )}
          </tbody>
        </table>
      </div>

      {/* Pagination */}
      {data.last_page > 1 && (
        <div style={{ display: 'flex', justifyContent: 'center', gap: 8, marginTop: 16 }}>
          {Array.from({ length: data.last_page }, (_, i) => i + 1).map(p => (
            <button key={p} onClick={() => setPage(p)}
              style={{
                padding: '6px 12px', borderRadius: 6, border: 'none', fontSize: 13, cursor: 'pointer',
                background: p === data.current_page ? '#6C3FA0' : '#251E33', color: '#E8E0F0',
              }}>{p}</button>
          ))}
        </div>
      )}
    </div>
  );
}
