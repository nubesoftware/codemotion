import { useState, useEffect, useCallback } from 'react';
import { specialists, consultations } from '../api/endpoints';
import { Plus, Pencil, Trash2, X, Check, Star, MapPin, Clock, Phone, Mail, BadgeCheck, User, Heart } from 'lucide-react';

// ---------------------------------------------------------------------------
// Shared styles
// ---------------------------------------------------------------------------

const inputStyle = {
  width: '100%', padding: '10px 14px', borderRadius: 8, fontSize: 13,
  background: '#251E33', border: '1px solid #2D2440', color: '#E8E0F0',
  outline: 'none', boxSizing: 'border-box', fontFamily: 'inherit',
};

const textareaStyle = { ...inputStyle, resize: 'vertical', minHeight: 80 };

const labelStyle = { display: 'block', fontSize: 12, color: '#9B8BB0', marginBottom: 6, fontWeight: 500 };

const SPEC_COLORS = [
  { color: '#8B5CF6', bg: '#4C1D95' },
  { color: '#3B82F6', bg: '#1E3A5F' },
  { color: '#EC4899', bg: '#831843' },
  { color: '#F97316', bg: '#7C2D12' },
  { color: '#22C55E', bg: '#14532D' },
  { color: '#EAB308', bg: '#78350F' },
  { color: '#06B6D4', bg: '#164E63' },
  { color: '#EF4444', bg: '#7F1D1D' },
];

const getSpecColor = (idx) => SPEC_COLORS[idx % SPEC_COLORS.length];

const STATUS_BADGE = {
  pending: { color: '#EAB308', bg: '#78350F', label: 'In attesa' },
  active: { color: '#22C55E', bg: '#14532D', label: 'Attiva' },
  completed: { color: '#3B82F6', bg: '#1E3A5F', label: 'Completata' },
  cancelled: { color: '#9B8BB0', bg: '#251E33', label: 'Annullata' },
};

const emptyForm = {
  name: '', title: '', phone: '', email: '', bio: '', location: '',
  availability: '', specializations: [], max_active_cases: 5,
};

// ---------------------------------------------------------------------------
// Stars component
// ---------------------------------------------------------------------------

function Stars({ rating, size = 14 }) {
  const full = Math.floor(rating || 0);
  const half = (rating || 0) - full >= 0.5;
  return (
    <span style={{ display: 'inline-flex', alignItems: 'center', gap: 1 }}>
      {[...Array(5)].map((_, i) => (
        <Star
          key={i}
          size={size}
          fill={i < full ? '#EAB308' : i === full && half ? 'url(#half)' : 'none'}
          color={i < full || (i === full && half) ? '#EAB308' : '#4A3F5C'}
          strokeWidth={1.5}
        />
      ))}
      {rating != null && (
        <span style={{ fontSize: size - 2, color: '#9B8BB0', marginLeft: 4 }}>{rating.toFixed(1)}</span>
      )}
    </span>
  );
}

// ---------------------------------------------------------------------------
// TagInput component
// ---------------------------------------------------------------------------

function TagInput({ value = [], onChange, placeholder }) {
  const [input, setInput] = useState('');
  const handleKey = (e) => {
    if ((e.key === 'Enter' || e.key === ',') && input.trim()) {
      e.preventDefault();
      if (!value.includes(input.trim())) {
        onChange([...value, input.trim()]);
      }
      setInput('');
    }
    if (e.key === 'Backspace' && !input && value.length) {
      onChange(value.slice(0, -1));
    }
  };
  return (
    <div style={{
      ...inputStyle, display: 'flex', flexWrap: 'wrap', gap: 6, padding: '6px 10px',
      minHeight: 42, alignItems: 'center',
    }}>
      {value.map((tag, i) => {
        const c = getSpecColor(i);
        return (
          <span key={tag} style={{
            display: 'inline-flex', alignItems: 'center', gap: 4,
            padding: '2px 10px', borderRadius: 20, fontSize: 11, fontWeight: 600,
            background: c.bg, color: c.color,
          }}>
            {tag}
            <X size={12} style={{ cursor: 'pointer' }} onClick={() => onChange(value.filter((_, j) => j !== i))} />
          </span>
        );
      })}
      <input
        value={input} onChange={(e) => setInput(e.target.value)} onKeyDown={handleKey}
        placeholder={value.length ? '' : placeholder}
        style={{ border: 'none', background: 'none', color: '#E8E0F0', outline: 'none', fontSize: 13, flex: 1, minWidth: 80 }}
      />
    </div>
  );
}

// ---------------------------------------------------------------------------
// AddEditModal
// ---------------------------------------------------------------------------

function AddEditModal({ open, onClose, onSave, initial }) {
  const [form, setForm] = useState(emptyForm);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    if (open) setForm(initial ? { ...emptyForm, ...initial } : { ...emptyForm });
  }, [open, initial]);

  if (!open) return null;

  const set = (k, v) => setForm((f) => ({ ...f, [k]: v }));

  const handleSave = async () => {
    setSaving(true);
    try {
      await onSave(form);
      onClose();
    } catch { /* handled upstream */ }
    setSaving(false);
  };

  return (
    <div style={{
      position: 'fixed', inset: 0, zIndex: 1000, display: 'flex', alignItems: 'center', justifyContent: 'center',
      background: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)',
    }} onClick={onClose}>
      <div style={{
        background: '#1A1425', borderRadius: 16, border: '1px solid #2D2440',
        padding: 32, width: '100%', maxWidth: 560, maxHeight: '90vh', overflowY: 'auto',
      }} onClick={(e) => e.stopPropagation()}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 24 }}>
          <h2 style={{ margin: 0, fontSize: 20, fontWeight: 700, color: '#E8B4F8' }}>
            {initial ? 'Modifica specialista' : 'Nuovo specialista'}
          </h2>
          <button onClick={onClose} style={{ background: 'none', border: 'none', color: '#9B8BB0', cursor: 'pointer' }}>
            <X size={20} />
          </button>
        </div>

        <div style={{ display: 'flex', flexDirection: 'column', gap: 16 }}>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16 }}>
            <div>
              <label style={labelStyle}>Nome completo</label>
              <input style={inputStyle} value={form.name} onChange={(e) => set('name', e.target.value)} placeholder="Dott.ssa Maria Rossi" />
            </div>
            <div>
              <label style={labelStyle}>Titolo</label>
              <input style={inputStyle} value={form.title} onChange={(e) => set('title', e.target.value)} placeholder="Psicologa clinica" />
            </div>
          </div>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16 }}>
            <div>
              <label style={labelStyle}>Telefono</label>
              <input style={inputStyle} value={form.phone} onChange={(e) => set('phone', e.target.value)} placeholder="+393331234567" />
            </div>
            <div>
              <label style={labelStyle}>Email</label>
              <input style={inputStyle} value={form.email} onChange={(e) => set('email', e.target.value)} placeholder="email@example.com" />
            </div>
          </div>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16 }}>
            <div>
              <label style={labelStyle}>Localita</label>
              <input style={inputStyle} value={form.location} onChange={(e) => set('location', e.target.value)} placeholder="Roma" />
            </div>
            <div>
              <label style={labelStyle}>Disponibilita</label>
              <input style={inputStyle} value={form.availability} onChange={(e) => set('availability', e.target.value)} placeholder="Lun-Ven 9-18" />
            </div>
          </div>

          <div>
            <label style={labelStyle}>Specializzazioni (Invio per aggiungere)</label>
            <TagInput value={form.specializations} onChange={(v) => set('specializations', v)} placeholder="es. violenza domestica, trauma" />
          </div>

          <div>
            <label style={labelStyle}>Bio</label>
            <textarea style={textareaStyle} value={form.bio} onChange={(e) => set('bio', e.target.value)} placeholder="Breve biografia professionale..." />
          </div>

          <div>
            <label style={labelStyle}>Casi attivi massimi</label>
            <input style={{ ...inputStyle, width: 120 }} type="number" min={1} max={50}
              value={form.max_active_cases} onChange={(e) => set('max_active_cases', parseInt(e.target.value) || 1)} />
          </div>
        </div>

        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 12, marginTop: 28 }}>
          <button onClick={onClose} style={{
            padding: '10px 20px', borderRadius: 8, border: '1px solid #2D2440',
            background: 'transparent', color: '#9B8BB0', cursor: 'pointer', fontSize: 13, fontWeight: 600,
          }}>Annulla</button>
          <button onClick={handleSave} disabled={saving || !form.name.trim()} style={{
            padding: '10px 24px', borderRadius: 8, border: 'none',
            background: saving || !form.name.trim() ? '#3D2E56' : '#6C3FA0', color: '#fff',
            cursor: saving || !form.name.trim() ? 'not-allowed' : 'pointer', fontSize: 13, fontWeight: 600,
          }}>
            {saving ? 'Salvataggio...' : initial ? 'Salva modifiche' : 'Crea specialista'}
          </button>
        </div>
      </div>
    </div>
  );
}

// ---------------------------------------------------------------------------
// SpecialistsPage
// ---------------------------------------------------------------------------

export default function SpecialistsPage() {
  const [tab, setTab] = useState('specialists');
  const [list, setList] = useState([]);
  const [consults, setConsults] = useState([]);
  const [loading, setLoading] = useState(true);
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState(null);

  // Stats
  const total = list.length;
  const verified = list.filter((s) => s.is_verified).length;
  const available = list.filter((s) => s.is_available).length;
  const activeConsults = consults.filter((c) => c.status === 'active').length;

  const fetchAll = useCallback(async () => {
    setLoading(true);
    try {
      const [sRes, cRes] = await Promise.all([specialists.list(), consultations.list()]);
      setList(sRes.data?.data || sRes.data || []);
      setConsults(cRes.data?.data || cRes.data || []);
    } catch (e) {
      console.error('Failed to fetch specialists', e);
    }
    setLoading(false);
  }, []);

  useEffect(() => { fetchAll(); }, [fetchAll]);

  const handleCreate = async (form) => {
    await specialists.create(form);
    fetchAll();
  };

  const handleUpdate = async (form) => {
    await specialists.update(form.id, form);
    fetchAll();
  };

  const handleDelete = async (id) => {
    if (!window.confirm('Eliminare questo specialista?')) return;
    await specialists.delete(id);
    fetchAll();
  };

  const handleVerify = async (id) => {
    await specialists.verify(id);
    fetchAll();
  };

  const handleToggleAvailable = async (spec) => {
    await specialists.update(spec.id, { ...spec, is_available: !spec.is_available });
    fetchAll();
  };

  // ---------------------------------------------------------------------------
  // Tab buttons
  // ---------------------------------------------------------------------------

  const tabBtn = (key, label) => ({
    padding: '10px 24px', borderRadius: 8, border: 'none', fontSize: 14, fontWeight: 600,
    cursor: 'pointer', transition: 'all 0.15s',
    background: tab === key ? '#6C3FA0' : '#251E33',
    color: tab === key ? '#fff' : '#9B8BB0',
  });

  // ---------------------------------------------------------------------------
  // Render
  // ---------------------------------------------------------------------------

  return (
    <div style={{ minHeight: '100%', background: '#110E19', color: '#E8E0F0' }}>
      {/* Header */}
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 28 }}>
        <div>
          <h1 style={{ margin: 0, fontSize: 26, fontWeight: 700, color: '#E8B4F8' }}>Specialisti</h1>
          <p style={{ margin: '4px 0 0', fontSize: 14, color: '#9B8BB0' }}>
            Gestione specialisti e consultazioni
          </p>
        </div>
        {tab === 'specialists' && (
          <button onClick={() => { setEditing(null); setModalOpen(true); }} style={{
            display: 'flex', alignItems: 'center', gap: 8, padding: '10px 20px',
            borderRadius: 8, border: 'none', background: '#6C3FA0', color: '#fff',
            cursor: 'pointer', fontSize: 13, fontWeight: 600,
          }}>
            <Plus size={16} /> Aggiungi specialista
          </button>
        )}
      </div>

      {/* Tabs */}
      <div style={{ display: 'flex', gap: 8, marginBottom: 24 }}>
        <button style={tabBtn('specialists', 'Specialisti')} onClick={() => setTab('specialists')}>Specialisti</button>
        <button style={tabBtn('consultations', 'Consultazioni')} onClick={() => setTab('consultations')}>Consultazioni</button>
      </div>

      {/* Stats bar */}
      <div style={{
        display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 16, marginBottom: 28,
      }}>
        {[
          { label: 'Totale specialisti', value: total, color: '#8B5CF6' },
          { label: 'Verificati', value: verified, color: '#22C55E' },
          { label: 'Disponibili', value: available, color: '#3B82F6' },
          { label: 'Consultazioni attive', value: activeConsults, color: '#F97316' },
        ].map((s) => (
          <div key={s.label} style={{
            background: '#1A1425', borderRadius: 12, padding: '20px 24px',
            border: '1px solid #2D2440',
          }}>
            <div style={{ fontSize: 12, color: '#9B8BB0', marginBottom: 6 }}>{s.label}</div>
            <div style={{ fontSize: 28, fontWeight: 700, color: s.color }}>{s.value}</div>
          </div>
        ))}
      </div>

      {loading ? (
        <div style={{ textAlign: 'center', padding: 60, color: '#9B8BB0' }}>Caricamento...</div>
      ) : tab === 'specialists' ? (
        /* ---- Specialists grid ---- */
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 20 }}>
          {list.map((spec) => (
            <div key={spec.id} style={{
              background: '#1A1425', borderRadius: 14, border: '1px solid #2D2440',
              padding: 24, display: 'flex', flexDirection: 'column', gap: 14,
            }}>
              {/* Top row: name + verified */}
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start' }}>
                <div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                    <span style={{ fontSize: 16, fontWeight: 700, color: '#E8E0F0' }}>{spec.name}</span>
                    {spec.is_verified && (
                      <BadgeCheck size={16} color="#22C55E" />
                    )}
                  </div>
                  <div style={{ fontSize: 13, color: '#9B8BB0', marginTop: 2 }}>{spec.title}</div>
                </div>
                {/* Available toggle */}
                <button onClick={() => handleToggleAvailable(spec)} style={{
                  padding: '4px 12px', borderRadius: 20, border: 'none', fontSize: 11, fontWeight: 600,
                  cursor: 'pointer',
                  background: spec.is_available ? '#14532D' : '#3D2E56',
                  color: spec.is_available ? '#22C55E' : '#9B8BB0',
                }}>
                  {spec.is_available ? 'Disponibile' : 'Non disponibile'}
                </button>
              </div>

              {/* Specializations */}
              {spec.specializations?.length > 0 && (
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6 }}>
                  {spec.specializations.map((s, i) => {
                    const c = getSpecColor(i);
                    return (
                      <span key={s} style={{
                        padding: '3px 10px', borderRadius: 20, fontSize: 11, fontWeight: 600,
                        background: c.bg, color: c.color,
                      }}>{s}</span>
                    );
                  })}
                </div>
              )}

              {/* Location + availability */}
              <div style={{ display: 'flex', gap: 16, fontSize: 12, color: '#9B8BB0' }}>
                {spec.location && (
                  <span style={{ display: 'flex', alignItems: 'center', gap: 4 }}>
                    <MapPin size={12} /> {spec.location}
                  </span>
                )}
                {spec.availability && (
                  <span style={{ display: 'flex', alignItems: 'center', gap: 4 }}>
                    <Clock size={12} /> {spec.availability}
                  </span>
                )}
              </div>

              {/* Stats row */}
              <div style={{
                display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 8,
                padding: '12px 0', borderTop: '1px solid #2D2440', borderBottom: '1px solid #2D2440',
              }}>
                <div>
                  <div style={{ fontSize: 11, color: '#9B8BB0', marginBottom: 4 }}>Valutazione</div>
                  <Stars rating={spec.avg_rating} size={12} />
                </div>
                <div>
                  <div style={{ fontSize: 11, color: '#9B8BB0', marginBottom: 4 }}>Consultazioni</div>
                  <div style={{ fontSize: 14, fontWeight: 600, color: '#E8E0F0' }}>{spec.total_consultations ?? 0}</div>
                </div>
                <div>
                  <div style={{ fontSize: 11, color: '#9B8BB0', marginBottom: 4 }}>Tasso risposta</div>
                  <div style={{ fontSize: 14, fontWeight: 600, color: '#3B82F6' }}>{spec.response_rate != null ? `${spec.response_rate}%` : '-'}</div>
                </div>
                <div>
                  <div style={{ fontSize: 11, color: '#9B8BB0', marginBottom: 4 }}>Casi attivi</div>
                  <div style={{ fontSize: 14, fontWeight: 600, color: '#E8E0F0' }}>
                    {spec.active_cases_count ?? 0} / {spec.max_active_cases ?? '-'}
                  </div>
                </div>
              </div>

              {/* Action buttons */}
              <div style={{ display: 'flex', gap: 8, marginTop: 'auto' }}>
                <button onClick={() => { setEditing(spec); setModalOpen(true); }} style={{
                  flex: 1, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 6,
                  padding: '8px 0', borderRadius: 8, border: '1px solid #2D2440',
                  background: 'transparent', color: '#9B8BB0', cursor: 'pointer', fontSize: 12, fontWeight: 600,
                }}>
                  <Pencil size={13} /> Modifica
                </button>
                {!spec.is_verified && (
                  <button onClick={() => handleVerify(spec.id)} style={{
                    flex: 1, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 6,
                    padding: '8px 0', borderRadius: 8, border: 'none',
                    background: '#14532D', color: '#22C55E', cursor: 'pointer', fontSize: 12, fontWeight: 600,
                  }}>
                    <Check size={13} /> Verifica
                  </button>
                )}
                <button onClick={() => handleDelete(spec.id)} style={{
                  padding: '8px 12px', borderRadius: 8, border: '1px solid #2D2440',
                  background: 'transparent', color: '#EF4444', cursor: 'pointer',
                }}>
                  <Trash2 size={14} />
                </button>
              </div>
            </div>
          ))}

          {list.length === 0 && (
            <div style={{
              gridColumn: '1 / -1', textAlign: 'center', padding: 60, color: '#9B8BB0',
              background: '#1A1425', borderRadius: 14, border: '1px solid #2D2440',
            }}>
              <Heart size={40} color="#3D2E56" style={{ marginBottom: 12 }} />
              <div style={{ fontSize: 16, fontWeight: 600, marginBottom: 4 }}>Nessuno specialista</div>
              <div style={{ fontSize: 13 }}>Aggiungi il primo specialista per iniziare</div>
            </div>
          )}
        </div>
      ) : (
        /* ---- Consultations table ---- */
        <div style={{
          background: '#1A1425', borderRadius: 14, border: '1px solid #2D2440', overflow: 'hidden',
        }}>
          <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: 13 }}>
            <thead>
              <tr style={{ borderBottom: '1px solid #2D2440' }}>
                {['ID', 'Stato', 'Specialista', 'Valutazione', 'Data', 'Feedback'].map((h) => (
                  <th key={h} style={{
                    textAlign: 'left', padding: '14px 16px', fontSize: 11, fontWeight: 600,
                    color: '#9B8BB0', textTransform: 'uppercase', letterSpacing: 0.5,
                  }}>{h}</th>
                ))}
              </tr>
            </thead>
            <tbody>
              {consults.map((c) => {
                const badge = STATUS_BADGE[c.status] || STATUS_BADGE.pending;
                return (
                  <tr key={c.id} style={{ borderBottom: '1px solid #2D2440' }}>
                    <td style={{ padding: '12px 16px', color: '#9B8BB0' }}>#{c.id}</td>
                    <td style={{ padding: '12px 16px' }}>
                      <span style={{
                        padding: '3px 10px', borderRadius: 20, fontSize: 11, fontWeight: 600,
                        background: badge.bg, color: badge.color,
                      }}>{badge.label}</span>
                    </td>
                    <td style={{ padding: '12px 16px', color: '#E8E0F0', fontWeight: 500 }}>
                      {c.specialist_name || c.specialist?.name || '-'}
                    </td>
                    <td style={{ padding: '12px 16px' }}>
                      {c.rating ? <Stars rating={c.rating} size={12} /> : <span style={{ color: '#4A3F5C' }}>-</span>}
                    </td>
                    <td style={{ padding: '12px 16px', color: '#9B8BB0' }}>
                      {c.created_at ? new Date(c.created_at).toLocaleDateString('it-IT') : '-'}
                    </td>
                    <td style={{ padding: '12px 16px', color: '#9B8BB0', maxWidth: 240, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                      {c.feedback || '-'}
                    </td>
                  </tr>
                );
              })}
              {consults.length === 0 && (
                <tr>
                  <td colSpan={6} style={{ padding: 40, textAlign: 'center', color: '#9B8BB0' }}>
                    Nessuna consultazione trovata
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      )}

      {/* Modal */}
      <AddEditModal
        open={modalOpen}
        onClose={() => setModalOpen(false)}
        onSave={editing ? handleUpdate : handleCreate}
        initial={editing}
      />
    </div>
  );
}
