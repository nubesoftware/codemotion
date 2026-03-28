import { useState, useEffect } from 'react';
import { auditLogs } from '../api/endpoints';

export default function AuditLogPage() {
  const [data, setData] = useState({ data: [], current_page: 1, last_page: 1 });
  const [page, setPage] = useState(1);

  useEffect(() => {
    auditLogs.list({ page }).then(r => setData(r.data));
  }, [page]);

  return (
    <div>
      <h1 style={{ fontSize: 24, fontWeight: 700, marginBottom: 24 }}>Audit Log</h1>

      <div style={{ background: '#1A1425', border: '1px solid #2D2440', borderRadius: 12, overflow: 'hidden' }}>
        <table style={{ width: '100%', borderCollapse: 'collapse' }}>
          <thead>
            <tr style={{ borderBottom: '1px solid #2D2440' }}>
              {['ID', 'Admin', 'Azione', 'Entita', 'Dettagli', 'Data'].map(h => (
                <th key={h} style={{ padding: '12px 16px', textAlign: 'left', fontSize: 12, color: '#9B8BB0', fontWeight: 600 }}>{h}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {data.data.map(log => (
              <tr key={log.id} style={{ borderBottom: '1px solid #2D2440' }}>
                <td style={{ padding: '12px 16px', fontSize: 13 }}>#{log.id}</td>
                <td style={{ padding: '12px 16px', fontSize: 13 }}>
                  {log.admin?.name || 'Sistema'}
                </td>
                <td style={{ padding: '12px 16px' }}>
                  <span style={{
                    fontSize: 12, padding: '3px 8px', borderRadius: 6, fontWeight: 500,
                    background: log.action === 'delete' ? 'rgba(239, 68, 68, 0.15)' :
                               log.action === 'create' ? 'rgba(16, 185, 129, 0.15)' :
                               log.action === 'update' ? 'rgba(245, 158, 11, 0.15)' :
                               'rgba(139, 95, 191, 0.15)',
                    color: log.action === 'delete' ? '#EF4444' :
                           log.action === 'create' ? '#10B981' :
                           log.action === 'update' ? '#F59E0B' :
                           '#8B5FBF',
                  }}>
                    {log.action}
                  </span>
                </td>
                <td style={{ padding: '12px 16px', fontSize: 13, color: '#9B8BB0' }}>
                  {log.entity_type} {log.entity_id ? `#${log.entity_id}` : ''}
                </td>
                <td style={{ padding: '12px 16px', fontSize: 12, color: '#9B8BB0', maxWidth: 250, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                  {log.details ? (typeof log.details === 'string' ? log.details : JSON.stringify(log.details)) : '-'}
                </td>
                <td style={{ padding: '12px 16px', fontSize: 12, color: '#9B8BB0' }}>
                  {new Date(log.created_at).toLocaleString('it')}
                </td>
              </tr>
            ))}
            {data.data.length === 0 && (
              <tr><td colSpan={6} style={{ padding: 40, textAlign: 'center', color: '#9B8BB0' }}>Nessun log trovato</td></tr>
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
