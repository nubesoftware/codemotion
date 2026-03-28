import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { analyses } from '../api/endpoints';

const RISK_BADGE = {
  none: { bg: '#374151', color: '#D1D5DB', label: 'Nessuno' },
  low: { bg: '#065F46', color: '#6EE7B7', label: 'Basso' },
  medium: { bg: '#78350F', color: '#FCD34D', label: 'Medio' },
  high: { bg: '#7C2D12', color: '#FDBA74', label: 'Alto' },
  critical: { bg: '#7F1D1D', color: '#FCA5A5', label: 'Critico' },
};

export default function AnalysesPage() {
  const [data, setData] = useState({ data: [], current_page: 1, last_page: 1 });
  const [filters, setFilters] = useState({ status: '', risk_level: '', page: 1 });
  const navigate = useNavigate();

  useEffect(() => {
    analyses.list(filters).then(r => setData(r.data));
  }, [filters]);

  return (
    <div>
      <h1 style={{ fontSize: 24, fontWeight: 700, marginBottom: 24 }}>Analisi</h1>

      {/* Filters */}
      <div style={{ display: 'flex', gap: 12, marginBottom: 20 }}>
        <select value={filters.risk_level} onChange={e => setFilters(f => ({ ...f, risk_level: e.target.value, page: 1 }))}
          style={{ padding: '8px 12px', borderRadius: 8, background: '#251E33', border: '1px solid #2D2440', color: '#E8E0F0', fontSize: 13 }}>
          <option value="">Tutti i livelli</option>
          <option value="none">Nessuno</option>
          <option value="low">Basso</option>
          <option value="medium">Medio</option>
          <option value="high">Alto</option>
          <option value="critical">Critico</option>
        </select>
        <select value={filters.status} onChange={e => setFilters(f => ({ ...f, status: e.target.value, page: 1 }))}
          style={{ padding: '8px 12px', borderRadius: 8, background: '#251E33', border: '1px solid #2D2440', color: '#E8E0F0', fontSize: 13 }}>
          <option value="">Tutti gli stati</option>
          <option value="completed">Completata</option>
          <option value="processing">In corso</option>
          <option value="failed">Fallita</option>
        </select>
      </div>

      {/* Table */}
      <div style={{ background: '#1A1425', border: '1px solid #2D2440', borderRadius: 12, overflow: 'hidden' }}>
        <table style={{ width: '100%', borderCollapse: 'collapse' }}>
          <thead>
            <tr style={{ borderBottom: '1px solid #2D2440' }}>
              {['ID', 'Utente', 'Stato', 'Score', 'Livello', 'Messaggi', 'Data'].map(h => (
                <th key={h} style={{ padding: '12px 16px', textAlign: 'left', fontSize: 12, color: '#9B8BB0', fontWeight: 600 }}>{h}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {data.data.map(a => {
              const badge = RISK_BADGE[a.risk_level] || RISK_BADGE.none;
              return (
                <tr key={a.id} onClick={() => navigate(`/analyses/${a.id}`)}
                  style={{ borderBottom: '1px solid #2D2440', cursor: 'pointer' }}
                  onMouseEnter={e => e.currentTarget.style.background = '#251E33'}
                  onMouseLeave={e => e.currentTarget.style.background = 'transparent'}>
                  <td style={{ padding: '12px 16px', fontSize: 13 }}>#{a.id}</td>
                  <td style={{ padding: '12px 16px', fontSize: 13, color: '#9B8BB0' }}>{a.user?.user_key?.slice(0, 8)}...</td>
                  <td style={{ padding: '12px 16px' }}>
                    <span style={{ fontSize: 12, padding: '3px 8px', borderRadius: 6, background: a.status === 'completed' ? '#065F46' : a.status === 'failed' ? '#7F1D1D' : '#78350F', color: a.status === 'completed' ? '#6EE7B7' : a.status === 'failed' ? '#FCA5A5' : '#FCD34D' }}>
                      {a.status}
                    </span>
                  </td>
                  <td style={{ padding: '12px 16px', fontSize: 14, fontWeight: 600 }}>{a.risk_score ?? '-'}</td>
                  <td style={{ padding: '12px 16px' }}>
                    <span style={{ fontSize: 12, padding: '3px 8px', borderRadius: 6, background: badge.bg, color: badge.color }}>{badge.label}</span>
                  </td>
                  <td style={{ padding: '12px 16px', fontSize: 13, color: '#9B8BB0' }}>{a.message_count}</td>
                  <td style={{ padding: '12px 16px', fontSize: 12, color: '#9B8BB0' }}>{new Date(a.created_at).toLocaleString('it')}</td>
                </tr>
              );
            })}
            {data.data.length === 0 && (
              <tr><td colSpan={7} style={{ padding: 40, textAlign: 'center', color: '#9B8BB0' }}>Nessuna analisi trovata</td></tr>
            )}
          </tbody>
        </table>
      </div>

      {/* Pagination */}
      {data.last_page > 1 && (
        <div style={{ display: 'flex', justifyContent: 'center', gap: 8, marginTop: 16 }}>
          {Array.from({ length: data.last_page }, (_, i) => i + 1).map(p => (
            <button key={p} onClick={() => setFilters(f => ({ ...f, page: p }))}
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
