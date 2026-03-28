import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { analyses } from '../api/endpoints';
import { ArrowLeft } from 'lucide-react';

const RISK_COLORS = { none: '#6B7280', low: '#10B981', medium: '#F59E0B', high: '#F97316', critical: '#EF4444' };

export default function AnalysisDetailPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const [data, setData] = useState(null);

  useEffect(() => { analyses.get(id).then(r => setData(r.data)); }, [id]);

  if (!data) return <div style={{ color: '#9B8BB0' }}>Caricamento...</div>;

  const details = data.risk_details || {};
  const patterns = details.matched_patterns || [];

  return (
    <div>
      <button onClick={() => navigate('/analyses')} style={{
        background: 'none', border: 'none', color: '#9B8BB0', cursor: 'pointer',
        display: 'flex', alignItems: 'center', gap: 6, fontSize: 13, marginBottom: 16,
      }}>
        <ArrowLeft size={16} /> Torna alle analisi
      </button>

      <div style={{ display: 'flex', alignItems: 'center', gap: 16, marginBottom: 24 }}>
        <h1 style={{ fontSize: 24, fontWeight: 700 }}>Analisi #{data.id}</h1>
        <span style={{
          fontSize: 14, padding: '4px 12px', borderRadius: 8, fontWeight: 600,
          background: `${RISK_COLORS[data.risk_level]}20`, color: RISK_COLORS[data.risk_level],
        }}>
          {data.risk_level?.toUpperCase()} ({data.risk_score} pt)
        </span>
      </div>

      {/* Info grid */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 12, marginBottom: 24 }}>
        {[
          { label: 'Stato', value: data.status },
          { label: 'Messaggi', value: data.message_count },
          { label: 'Lingua', value: data.language },
          { label: 'Data', value: new Date(data.created_at).toLocaleString('it') },
        ].map(({ label, value }) => (
          <div key={label} style={{ background: '#1A1425', border: '1px solid #2D2440', borderRadius: 10, padding: 16 }}>
            <div style={{ fontSize: 12, color: '#9B8BB0', marginBottom: 4 }}>{label}</div>
            <div style={{ fontSize: 15, fontWeight: 600 }}>{value}</div>
          </div>
        ))}
      </div>

      {/* Matched patterns */}
      {patterns.length > 0 && (
        <div style={{ background: '#1A1425', border: '1px solid #2D2440', borderRadius: 12, padding: 20, marginBottom: 24 }}>
          <h3 style={{ fontSize: 15, fontWeight: 600, color: '#E8B4F8', marginBottom: 16 }}>Pattern rilevati</h3>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
            {patterns.map((p, i) => (
              <div key={i} style={{ background: '#251E33', borderRadius: 10, padding: 16 }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 8 }}>
                  <div>
                    <span style={{ fontWeight: 600, fontSize: 14 }}>{p.label}</span>
                    <span style={{ fontSize: 12, color: '#9B8BB0', marginLeft: 8 }}>{p.category}</span>
                  </div>
                  <div style={{ display: 'flex', gap: 12, fontSize: 12, color: '#9B8BB0' }}>
                    <span>Severity: {p.severity_base}</span>
                    <span>Occorrenze: {p.count}x</span>
                    <span>Confidence: {(p.confidence * 100).toFixed(0)}%</span>
                  </div>
                </div>
                {p.evidence?.length > 0 && (
                  <div style={{ fontSize: 13, color: '#9B8BB0' }}>
                    {p.evidence.map((e, j) => (
                      <div key={j} style={{ padding: '4px 0', borderTop: j > 0 ? '1px solid #2D2440' : 'none' }}>"{e}"</div>
                    ))}
                  </div>
                )}
              </div>
            ))}
          </div>
        </div>
      )}

      {/* Messages */}
      {data.analysis_messages?.length > 0 && (
        <div style={{ background: '#1A1425', border: '1px solid #2D2440', borderRadius: 12, padding: 20 }}>
          <h3 style={{ fontSize: 15, fontWeight: 600, color: '#E8B4F8', marginBottom: 16 }}>
            Messaggi ({data.analysis_messages.length})
          </h3>
          <div style={{ maxHeight: 400, overflowY: 'auto', display: 'flex', flexDirection: 'column', gap: 4 }}>
            {data.analysis_messages.map((m) => {
              const hasFlags = m.risk_flags && m.risk_flags.length > 0;
              return (
                <div key={m.id} style={{
                  padding: '8px 12px', borderRadius: 8, fontSize: 13,
                  background: hasFlags ? 'rgba(239, 68, 68, 0.08)' : 'transparent',
                  borderLeft: hasFlags ? '3px solid #EF4444' : '3px solid transparent',
                }}>
                  <span style={{ fontWeight: 600, color: '#8B5FBF' }}>{m.sender}</span>
                  <span style={{ color: '#9B8BB0', marginLeft: 8, fontSize: 11 }}>
                    {m.sent_at ? new Date(m.sent_at).toLocaleString('it') : ''}
                  </span>
                  <div style={{ marginTop: 2 }}>{m.message}</div>
                </div>
              );
            })}
          </div>
        </div>
      )}
    </div>
  );
}
