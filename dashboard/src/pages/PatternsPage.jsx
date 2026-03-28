import { useState, useEffect, useCallback } from 'react';
import { riskPatterns } from '../api/endpoints';
import { Plus, Pencil, Trash2, X, Check, ChevronDown, Search, AlertTriangle } from 'lucide-react';

// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------

const CATEGORIES = [
  { value: 'coercive_control', label: 'Controllo coercitivo', color: '#F97316', bg: '#7C2D12' },
  { value: 'digital_stalking', label: 'Stalking digitale', color: '#3B82F6', bg: '#1E3A5F' },
  { value: 'economic', label: 'Economico', color: '#EAB308', bg: '#78350F' },
  { value: 'physical', label: 'Fisico', color: '#EF4444', bg: '#7F1D1D' },
  { value: 'psychological', label: 'Psicologico', color: '#8B5CF6', bg: '#4C1D95' },
  { value: 'sexual', label: 'Sessuale', color: '#EC4899', bg: '#831843' },
  { value: 'immediacy', label: 'Immediatezza', color: '#DC2626', bg: '#6B1A1A' },
];

const RESPONSE_MODES = [
  { value: 'validate_feelings', label: 'Valida sentimenti' },
  { value: 'explain_pattern', label: 'Spiega pattern' },
  { value: 'ask_safety_check', label: 'Verifica sicurezza' },
  { value: 'offer_human_operator', label: 'Operatore umano' },
  { value: 'offer_hotline', label: 'Hotline' },
  { value: 'suggest_safety_plan', label: 'Piano sicurezza' },
  { value: 'suggest_documentation', label: 'Documentazione' },
  { value: 'emergency_redirect', label: 'Redirect emergenza' },
];

const getCat = (val) => CATEGORIES.find(c => c.value === val) || { color: '#9B8BB0', bg: '#251E33', label: val };

const SEVERITY_COLORS = ['#22C55E', '#84CC16', '#CADE2B', '#EAB308', '#F97316', '#EF4444', '#DC2626'];

// ---------------------------------------------------------------------------
// Shared styles
// ---------------------------------------------------------------------------

const inputStyle = {
  width: '100%', padding: '10px 14px', borderRadius: 8, fontSize: 13,
  background: '#251E33', border: '1px solid #2D2440', color: '#E8E0F0',
  outline: 'none', boxSizing: 'border-box', fontFamily: 'inherit',
};

const textareaStyle = { ...inputStyle, resize: 'vertical', minHeight: 64 };

const selectStyle = { ...inputStyle, appearance: 'none', cursor: 'pointer' };

const labelStyle = { display: 'block', fontSize: 12, color: '#9B8BB0', marginBottom: 6, fontWeight: 500 };

const sectionTitleStyle = {
  fontSize: 15, fontWeight: 700, color: '#E8B4F8', margin: 0, marginBottom: 16,
  paddingBottom: 10, borderBottom: '1px solid #2D2440',
};

const pillBtn = (active, activeColor = '#6C3FA0') => ({
  padding: '4px 10px', borderRadius: 20, border: 'none', fontSize: 11, fontWeight: 600,
  cursor: 'pointer', transition: 'all 0.15s',
  background: active ? activeColor : '#251E33',
  color: active ? '#fff' : '#9B8BB0',
});

// ---------------------------------------------------------------------------
// Empty form template
// ---------------------------------------------------------------------------

const emptyForm = {
  pattern_id: '', category: 'psychological', subcategory: '', label: '', description: '',
  intent_of_abuser: '', victim_impact: '',
  examples_positive: [], examples_borderline: [], examples_negative: [],
  linguistic_markers: [], behavioral_markers: [], conversation_markers: [],
  severity_base: 3, requires_context: false, requires_repetition: false,
  requires_human_review: false, handoff_recommended: false, emergency_trigger: false,
  boost_if_combined_with: [], suggested_response_modes: [],
  is_active: true,
};

// ---------------------------------------------------------------------------
// TagInput component
// ---------------------------------------------------------------------------

function TagInput({ value = [], onChange, placeholder = 'Digita e premi Invio...', color = '#8B5CF6', bgColor }) {
  const [text, setText] = useState('');
  const bg = bgColor || (color + '22');

  const add = () => {
    const trimmed = text.trim();
    if (trimmed && !value.includes(trimmed)) {
      onChange([...value, trimmed]);
    }
    setText('');
  };

  const remove = (idx) => onChange(value.filter((_, i) => i !== idx));

  const onKey = (e) => {
    if (e.key === 'Enter' || e.key === ',') {
      e.preventDefault();
      add();
    }
    if (e.key === 'Backspace' && text === '' && value.length > 0) {
      remove(value.length - 1);
    }
  };

  return (
    <div style={{
      background: '#251E33', border: '1px solid #2D2440', borderRadius: 8,
      padding: '6px 8px', display: 'flex', flexWrap: 'wrap', gap: 6, minHeight: 42, alignItems: 'center',
    }}>
      {value.map((tag, i) => (
        <span key={i} style={{
          display: 'inline-flex', alignItems: 'center', gap: 4, padding: '3px 8px',
          borderRadius: 6, fontSize: 12, fontWeight: 500, background: bg, color,
          whiteSpace: 'nowrap', maxWidth: '100%',
        }}>
          <span style={{ overflow: 'hidden', textOverflow: 'ellipsis' }}>{tag}</span>
          <button onClick={() => remove(i)} style={{
            background: 'none', border: 'none', color, cursor: 'pointer', padding: 0,
            display: 'flex', alignItems: 'center', flexShrink: 0,
          }}>
            <X size={12} />
          </button>
        </span>
      ))}
      <input
        value={text}
        onChange={e => setText(e.target.value)}
        onKeyDown={onKey}
        onBlur={() => { if (text.trim()) add(); }}
        placeholder={value.length === 0 ? placeholder : ''}
        style={{
          flex: 1, minWidth: 100, background: 'transparent', border: 'none',
          color: '#E8E0F0', fontSize: 13, outline: 'none', padding: '4px 2px',
        }}
      />
    </div>
  );
}

// ---------------------------------------------------------------------------
// Toggle switch
// ---------------------------------------------------------------------------

function Toggle({ checked, onChange, disabled }) {
  return (
    <button
      onClick={() => !disabled && onChange(!checked)}
      style={{
        width: 42, height: 24, borderRadius: 12, border: 'none', cursor: disabled ? 'default' : 'pointer',
        background: checked ? '#6C3FA0' : '#2D2440', position: 'relative', transition: 'background 0.2s',
        flexShrink: 0, opacity: disabled ? 0.5 : 1,
      }}
    >
      <div style={{
        width: 18, height: 18, borderRadius: '50%', background: '#E8E0F0',
        position: 'absolute', top: 3,
        left: checked ? 21 : 3, transition: 'left 0.2s',
      }} />
    </button>
  );
}

// ---------------------------------------------------------------------------
// Severity bar (visual blocks)
// ---------------------------------------------------------------------------

function SeverityBar({ value, size = 'normal' }) {
  const h = size === 'small' ? 6 : 10;
  const w = size === 'small' ? 14 : 20;
  const gap = size === 'small' ? 2 : 3;
  return (
    <div style={{ display: 'flex', gap, alignItems: 'center' }}>
      {Array.from({ length: 7 }, (_, i) => (
        <div key={i} style={{
          width: w, height: h, borderRadius: 3,
          background: i < value ? SEVERITY_COLORS[i] : '#2D2440',
          transition: 'background 0.15s',
        }} />
      ))}
    </div>
  );
}

// ---------------------------------------------------------------------------
// Severity slider
// ---------------------------------------------------------------------------

function SeveritySlider({ value, onChange }) {
  return (
    <div>
      <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 8 }}>
        <span style={{ fontSize: 12, color: '#9B8BB0' }}>Basso</span>
        <span style={{ fontSize: 16, fontWeight: 700, color: SEVERITY_COLORS[value - 1] }}>{value}</span>
        <span style={{ fontSize: 12, color: '#9B8BB0' }}>Critico</span>
      </div>
      <div style={{ position: 'relative', height: 32, display: 'flex', alignItems: 'center' }}>
        {/* Track background gradient */}
        <div style={{
          position: 'absolute', left: 0, right: 0, height: 8, borderRadius: 4,
          background: 'linear-gradient(90deg, #22C55E, #84CC16, #EAB308, #F97316, #EF4444, #DC2626)',
          opacity: 0.3,
        }} />
        {/* Active portion */}
        <div style={{
          position: 'absolute', left: 0, width: `${((value - 1) / 6) * 100}%`, height: 8, borderRadius: 4,
          background: `linear-gradient(90deg, #22C55E, ${SEVERITY_COLORS[value - 1]})`,
        }} />
        <input
          type="range" min={1} max={7} step={1} value={value}
          onChange={e => onChange(parseInt(e.target.value))}
          style={{
            width: '100%', position: 'relative', zIndex: 1,
            WebkitAppearance: 'none', appearance: 'none', background: 'transparent',
            height: 32, cursor: 'pointer',
          }}
        />
      </div>
      <style>{`
        input[type="range"]::-webkit-slider-thumb {
          -webkit-appearance: none; appearance: none;
          width: 22px; height: 22px; border-radius: 50%;
          background: #E8E0F0; border: 3px solid #6C3FA0;
          cursor: pointer; box-shadow: 0 2px 6px rgba(0,0,0,0.3);
        }
        input[type="range"]::-moz-range-thumb {
          width: 22px; height: 22px; border-radius: 50%;
          background: #E8E0F0; border: 3px solid #6C3FA0;
          cursor: pointer; box-shadow: 0 2px 6px rgba(0,0,0,0.3);
        }
        input[type="range"]::-webkit-slider-runnable-track { background: transparent; }
        input[type="range"]::-moz-range-track { background: transparent; }
      `}</style>
      <SeverityBar value={value} />
    </div>
  );
}

// ---------------------------------------------------------------------------
// Delete confirmation dialog
// ---------------------------------------------------------------------------

function DeleteDialog({ pattern, onConfirm, onCancel }) {
  return (
    <div style={{
      position: 'fixed', inset: 0, zIndex: 1100, display: 'flex', alignItems: 'center', justifyContent: 'center',
    }}>
      <div onClick={onCancel} style={{ position: 'absolute', inset: 0, background: 'rgba(0,0,0,0.6)' }} />
      <div style={{
        position: 'relative', background: '#1A1425', border: '1px solid #2D2440', borderRadius: 16,
        padding: 32, maxWidth: 420, width: '90%', textAlign: 'center',
      }}>
        <div style={{
          width: 56, height: 56, borderRadius: '50%', background: 'rgba(239,68,68,0.15)',
          display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 16px',
        }}>
          <AlertTriangle size={28} color="#EF4444" />
        </div>
        <h3 style={{ fontSize: 17, fontWeight: 700, color: '#E8E0F0', margin: '0 0 8px' }}>
          Conferma eliminazione
        </h3>
        <p style={{ fontSize: 13, color: '#9B8BB0', margin: '0 0 24px', lineHeight: 1.5 }}>
          Stai per eliminare il pattern <strong style={{ color: '#E8B4F8' }}>{pattern.pattern_id}</strong>
          {' '}&mdash; <em>{pattern.label}</em>. Questa azione non e reversibile.
        </p>
        <div style={{ display: 'flex', gap: 10, justifyContent: 'center' }}>
          <button onClick={onCancel} style={{
            padding: '10px 22px', borderRadius: 8, border: '1px solid #2D2440',
            background: 'transparent', color: '#9B8BB0', fontSize: 13, cursor: 'pointer', fontWeight: 500,
          }}>Annulla</button>
          <button onClick={onConfirm} style={{
            padding: '10px 22px', borderRadius: 8, border: 'none',
            background: '#EF4444', color: '#fff', fontSize: 13, cursor: 'pointer', fontWeight: 600,
          }}>Elimina</button>
        </div>
      </div>
    </div>
  );
}

// ---------------------------------------------------------------------------
// Full-screen modal (Edit / Create)
// ---------------------------------------------------------------------------

function PatternModal({ form, setForm, isEdit, onSave, onClose, saving, error }) {
  const update = (key, val) => setForm(prev => ({ ...prev, [key]: val }));
  const toggleArrayItem = (key, item) => {
    setForm(prev => {
      const arr = prev[key] || [];
      return { ...prev, [key]: arr.includes(item) ? arr.filter(v => v !== item) : [...arr, item] };
    });
  };

  return (
    <div style={{
      position: 'fixed', inset: 0, zIndex: 1000, display: 'flex', flexDirection: 'column',
      background: 'rgba(0,0,0,0.7)', backdropFilter: 'blur(4px)',
    }}>
      <div style={{
        flex: 1, overflow: 'auto', padding: '32px 0',
        display: 'flex', justifyContent: 'center',
      }}>
        <div style={{
          width: '100%', maxWidth: 960, margin: '0 24px',
          background: '#120E1A', border: '1px solid #2D2440', borderRadius: 16,
          padding: 0, display: 'flex', flexDirection: 'column',
        }}>
          {/* Header */}
          <div style={{
            display: 'flex', justifyContent: 'space-between', alignItems: 'center',
            padding: '20px 28px', borderBottom: '1px solid #2D2440',
            position: 'sticky', top: 0, background: '#120E1A', borderRadius: '16px 16px 0 0', zIndex: 2,
          }}>
            <h2 style={{ margin: 0, fontSize: 18, fontWeight: 700, color: '#E8B4F8' }}>
              {isEdit ? 'Modifica Pattern' : 'Nuovo Pattern'}
            </h2>
            <button onClick={onClose} style={{
              background: '#251E33', border: 'none', color: '#9B8BB0', cursor: 'pointer',
              width: 36, height: 36, borderRadius: 8, display: 'flex', alignItems: 'center', justifyContent: 'center',
            }}>
              <X size={18} />
            </button>
          </div>

          {/* Body */}
          <div style={{ padding: '24px 28px', overflowY: 'auto', flex: 1 }}>
            {error && (
              <div style={{
                padding: '12px 16px', borderRadius: 8, marginBottom: 20,
                background: 'rgba(239, 68, 68, 0.1)', border: '1px solid rgba(239, 68, 68, 0.3)',
                color: '#EF4444', fontSize: 13,
              }}>{error}</div>
            )}

            {/* Section 1: Identificazione */}
            <h3 style={sectionTitleStyle}>Identificazione</h3>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16, marginBottom: 16 }}>
              <div>
                <label style={labelStyle}>Pattern ID {isEdit && <span style={{ fontSize: 10, color: '#6C3FA0' }}>(non modificabile)</span>}</label>
                <input
                  value={form.pattern_id}
                  onChange={e => update('pattern_id', e.target.value.toUpperCase())}
                  disabled={isEdit}
                  placeholder="es. CC_001"
                  style={{ ...inputStyle, opacity: isEdit ? 0.5 : 1, cursor: isEdit ? 'not-allowed' : 'text' }}
                />
              </div>
              <div>
                <label style={labelStyle}>Categoria</label>
                <div style={{ position: 'relative' }}>
                  <select value={form.category} onChange={e => update('category', e.target.value)} style={selectStyle}>
                    {CATEGORIES.map(c => <option key={c.value} value={c.value}>{c.label}</option>)}
                  </select>
                  <ChevronDown size={14} color="#9B8BB0" style={{ position: 'absolute', right: 12, top: '50%', transform: 'translateY(-50%)', pointerEvents: 'none' }} />
                </div>
              </div>
            </div>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16, marginBottom: 16 }}>
              <div>
                <label style={labelStyle}>Sottocategoria</label>
                <input value={form.subcategory} onChange={e => update('subcategory', e.target.value)} placeholder="es. location_control" style={inputStyle} />
              </div>
              <div>
                <label style={labelStyle}>Label</label>
                <input value={form.label} onChange={e => update('label', e.target.value)} placeholder="Nome leggibile del pattern" style={inputStyle} />
              </div>
            </div>
            <div style={{ marginBottom: 28 }}>
              <label style={labelStyle}>Descrizione</label>
              <textarea value={form.description} onChange={e => update('description', e.target.value)} rows={3} placeholder="Descrizione dettagliata del pattern..." style={textareaStyle} />
            </div>

            {/* Section 2: Contesto e Impatto */}
            <h3 style={sectionTitleStyle}>Contesto e Impatto</h3>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16, marginBottom: 28 }}>
              <div>
                <label style={labelStyle}>Intento dell'abusante</label>
                <textarea value={form.intent_of_abuser} onChange={e => update('intent_of_abuser', e.target.value)} rows={3} placeholder="Quale obiettivo persegue l'abusante..." style={textareaStyle} />
              </div>
              <div>
                <label style={labelStyle}>Impatto sulla vittima</label>
                <textarea value={form.victim_impact} onChange={e => update('victim_impact', e.target.value)} rows={3} placeholder="Effetti sulla vittima..." style={textareaStyle} />
              </div>
            </div>

            {/* Section 3: Esempi */}
            <h3 style={sectionTitleStyle}>Esempi</h3>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: 16, marginBottom: 28 }}>
              <div>
                <label style={{ ...labelStyle, color: '#22C55E' }}>Esempi positivi (match)</label>
                <TagInput value={form.examples_positive} onChange={v => update('examples_positive', v)} color="#22C55E" bgColor="rgba(34,197,94,0.15)" placeholder="Aggiungi esempio..." />
              </div>
              <div>
                <label style={{ ...labelStyle, color: '#EAB308' }}>Esempi borderline</label>
                <TagInput value={form.examples_borderline} onChange={v => update('examples_borderline', v)} color="#EAB308" bgColor="rgba(234,179,8,0.15)" placeholder="Aggiungi esempio..." />
              </div>
              <div>
                <label style={{ ...labelStyle, color: '#EF4444' }}>Esempi negativi (no match)</label>
                <TagInput value={form.examples_negative} onChange={v => update('examples_negative', v)} color="#EF4444" bgColor="rgba(239,68,68,0.15)" placeholder="Aggiungi esempio..." />
              </div>
            </div>

            {/* Section 4: Markers */}
            <h3 style={sectionTitleStyle}>Markers</h3>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: 16, marginBottom: 28 }}>
              <div>
                <label style={labelStyle}>Markers linguistici</label>
                <TagInput value={form.linguistic_markers} onChange={v => update('linguistic_markers', v)} color="#8B5CF6" bgColor="rgba(139,92,246,0.15)" placeholder="Aggiungi marker..." />
              </div>
              <div>
                <label style={labelStyle}>Markers comportamentali</label>
                <TagInput value={form.behavioral_markers} onChange={v => update('behavioral_markers', v)} color="#3B82F6" bgColor="rgba(59,130,246,0.15)" placeholder="Aggiungi marker..." />
              </div>
              <div>
                <label style={labelStyle}>Markers conversazionali</label>
                <TagInput value={form.conversation_markers} onChange={v => update('conversation_markers', v)} color="#EC4899" bgColor="rgba(236,72,153,0.15)" placeholder="Aggiungi marker..." />
              </div>
            </div>

            {/* Section 5: Configurazione Rischio */}
            <h3 style={sectionTitleStyle}>Configurazione Rischio</h3>
            <div style={{ marginBottom: 20 }}>
              <label style={labelStyle}>Severita base (1-7)</label>
              <SeveritySlider value={form.severity_base} onChange={v => update('severity_base', v)} />
            </div>
            <div style={{
              display: 'flex', flexWrap: 'wrap', gap: 20, marginBottom: 20,
              padding: '16px 20px', background: '#1A1425', borderRadius: 12, border: '1px solid #2D2440',
            }}>
              {[
                { key: 'requires_context', label: 'Richiede contesto', color: '#8B5CF6' },
                { key: 'requires_repetition', label: 'Richiede ripetizione', color: '#3B82F6' },
                { key: 'requires_human_review', label: 'Revisione umana', color: '#EAB308' },
                { key: 'handoff_recommended', label: 'Handoff consigliato', color: '#F97316' },
                { key: 'emergency_trigger', label: 'Trigger emergenza', color: '#EF4444' },
              ].map(({ key, label, color }) => (
                <div key={key} style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
                  <Toggle checked={form[key]} onChange={v => update(key, v)} />
                  <span style={{ fontSize: 13, color: form[key] ? color : '#9B8BB0', fontWeight: form[key] ? 600 : 400, transition: 'color 0.15s' }}>
                    {label}
                  </span>
                </div>
              ))}
            </div>
            <div style={{ display: 'flex', alignItems: 'center', gap: 10, marginBottom: 28 }}>
              <Toggle checked={form.is_active} onChange={v => update('is_active', v)} />
              <span style={{ fontSize: 13, color: form.is_active ? '#22C55E' : '#9B8BB0', fontWeight: 600 }}>
                {form.is_active ? 'Attivo' : 'Disattivato'}
              </span>
            </div>

            {/* Section 6: Relazioni */}
            <h3 style={sectionTitleStyle}>Relazioni</h3>
            <div style={{ marginBottom: 16 }}>
              <label style={labelStyle}>Boost se combinato con (Pattern IDs)</label>
              <TagInput value={form.boost_if_combined_with} onChange={v => update('boost_if_combined_with', v)} color="#F97316" bgColor="rgba(249,115,22,0.15)" placeholder="es. THR_001" />
            </div>
            <div style={{ marginBottom: 8 }}>
              <label style={labelStyle}>Modalita di risposta suggerite</label>
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8 }}>
                {RESPONSE_MODES.map(m => {
                  const active = (form.suggested_response_modes || []).includes(m.value);
                  return (
                    <button key={m.value} onClick={() => toggleArrayItem('suggested_response_modes', m.value)}
                      style={{
                        padding: '7px 14px', borderRadius: 8, fontSize: 12, fontWeight: 500,
                        border: active ? '1px solid #6C3FA0' : '1px solid #2D2440',
                        background: active ? 'rgba(108,63,160,0.25)' : '#251E33',
                        color: active ? '#E8B4F8' : '#9B8BB0', cursor: 'pointer',
                        transition: 'all 0.15s',
                      }}
                    >
                      {active && <Check size={12} style={{ marginRight: 4, verticalAlign: -1 }} />}
                      {m.label}
                    </button>
                  );
                })}
              </div>
            </div>
          </div>

          {/* Footer */}
          <div style={{
            display: 'flex', gap: 10, justifyContent: 'flex-end', padding: '16px 28px',
            borderTop: '1px solid #2D2440', position: 'sticky', bottom: 0,
            background: '#120E1A', borderRadius: '0 0 16px 16px',
          }}>
            <button onClick={onClose} style={{
              padding: '10px 24px', borderRadius: 8, border: '1px solid #2D2440',
              background: 'transparent', color: '#9B8BB0', fontSize: 13, cursor: 'pointer', fontWeight: 500,
            }}>Annulla</button>
            <button onClick={onSave} disabled={saving} style={{
              display: 'flex', alignItems: 'center', gap: 6, padding: '10px 28px',
              borderRadius: 8, border: 'none', fontSize: 13, fontWeight: 600,
              cursor: saving ? 'wait' : 'pointer',
              background: saving ? '#4A2670' : 'linear-gradient(135deg, #6C3FA0, #8B5FBF)', color: '#fff',
            }}>
              <Check size={14} /> {saving ? 'Salvataggio...' : 'Salva'}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

// ---------------------------------------------------------------------------
// Pattern card
// ---------------------------------------------------------------------------

function PatternCard({ pattern, onEdit, onDelete, onToggleActive }) {
  const cat = getCat(pattern.category);

  const flags = [
    pattern.emergency_trigger && { label: 'Emergenza', color: '#EF4444', bg: 'rgba(239,68,68,0.15)' },
    pattern.handoff_recommended && { label: 'Handoff', color: '#F97316', bg: 'rgba(249,115,22,0.15)' },
    pattern.requires_context && { label: 'Contesto', color: '#8B5CF6', bg: 'rgba(139,92,246,0.15)' },
    pattern.requires_repetition && { label: 'Ripetizione', color: '#3B82F6', bg: 'rgba(59,130,246,0.15)' },
  ].filter(Boolean);

  return (
    <div style={{
      background: '#1A1425', border: '1px solid #2D2440', borderRadius: 14,
      padding: 20, display: 'flex', flexDirection: 'column', gap: 12,
      transition: 'border-color 0.2s, box-shadow 0.2s',
      position: 'relative', overflow: 'hidden',
    }}
      onMouseEnter={e => { e.currentTarget.style.borderColor = cat.color + '66'; e.currentTarget.style.boxShadow = `0 4px 20px ${cat.color}11`; }}
      onMouseLeave={e => { e.currentTarget.style.borderColor = '#2D2440'; e.currentTarget.style.boxShadow = 'none'; }}
    >
      {/* Top accent line */}
      <div style={{
        position: 'absolute', top: 0, left: 0, right: 0, height: 3,
        background: cat.color, opacity: pattern.is_active ? 1 : 0.3,
      }} />

      {/* Row 1: Category badge + Pattern ID + Active toggle */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 8, justifyContent: 'space-between' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
          <span style={{
            fontSize: 11, padding: '3px 10px', borderRadius: 6, fontWeight: 600,
            background: cat.bg, color: cat.color, whiteSpace: 'nowrap',
          }}>
            {cat.label}
          </span>
          <span style={{ fontSize: 12, fontFamily: 'monospace', color: '#9B8BB0' }}>
            {pattern.pattern_id}
          </span>
        </div>
        <Toggle checked={pattern.is_active} onChange={() => onToggleActive(pattern)} />
      </div>

      {/* Label */}
      <div style={{ fontSize: 15, fontWeight: 700, color: '#E8E0F0', lineHeight: 1.3 }}>
        {pattern.label || <span style={{ color: '#9B8BB0', fontStyle: 'italic' }}>Senza titolo</span>}
      </div>

      {/* Description (truncated) */}
      {pattern.description && (
        <div style={{
          fontSize: 12, color: '#9B8BB0', lineHeight: 1.5,
          display: '-webkit-box', WebkitLineClamp: 2, WebkitBoxOrient: 'vertical', overflow: 'hidden',
        }}>
          {pattern.description}
        </div>
      )}

      {/* Severity bar */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
        <span style={{ fontSize: 11, color: '#9B8BB0', minWidth: 48 }}>Severita</span>
        <SeverityBar value={pattern.severity_base} size="small" />
        <span style={{ fontSize: 12, fontWeight: 700, color: SEVERITY_COLORS[(pattern.severity_base || 1) - 1] }}>
          {pattern.severity_base}
        </span>
      </div>

      {/* Flag pills */}
      {flags.length > 0 && (
        <div style={{ display: 'flex', flexWrap: 'wrap', gap: 5 }}>
          {flags.map(f => (
            <span key={f.label} style={{
              fontSize: 10, padding: '2px 8px', borderRadius: 10, fontWeight: 600,
              background: f.bg, color: f.color,
            }}>
              {f.label}
            </span>
          ))}
        </div>
      )}

      {/* Action buttons */}
      <div style={{ display: 'flex', gap: 8, marginTop: 'auto', paddingTop: 4 }}>
        <button onClick={() => onEdit(pattern)} style={{
          flex: 1, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 6,
          padding: '8px 0', borderRadius: 8, border: '1px solid #2D2440',
          background: 'transparent', color: '#8B5FBF', cursor: 'pointer', fontSize: 12, fontWeight: 500,
          transition: 'background 0.15s',
        }}
          onMouseEnter={e => e.currentTarget.style.background = '#251E33'}
          onMouseLeave={e => e.currentTarget.style.background = 'transparent'}
        >
          <Pencil size={13} /> Modifica
        </button>
        <button onClick={() => onDelete(pattern)} style={{
          padding: '8px 12px', borderRadius: 8, border: '1px solid #2D2440',
          background: 'transparent', color: '#EF4444', cursor: 'pointer',
          display: 'flex', alignItems: 'center', transition: 'background 0.15s',
        }}
          onMouseEnter={e => e.currentTarget.style.background = 'rgba(239,68,68,0.08)'}
          onMouseLeave={e => e.currentTarget.style.background = 'transparent'}
        >
          <Trash2 size={13} />
        </button>
      </div>
    </div>
  );
}

// ---------------------------------------------------------------------------
// Main page component
// ---------------------------------------------------------------------------

export default function PatternsPage() {
  const [data, setData] = useState({ data: [], current_page: 1, last_page: 1 });
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(false);

  // Filters
  const [searchTerm, setSearchTerm] = useState('');
  const [categoryFilter, setCategoryFilter] = useState('');

  // Modal
  const [showModal, setShowModal] = useState(false);
  const [isEdit, setIsEdit] = useState(false);
  const [form, setForm] = useState({ ...emptyForm });
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState('');

  // Delete dialog
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);

  const load = useCallback(() => {
    setLoading(true);
    const params = { page };
    if (categoryFilter) params.category = categoryFilter;
    if (searchTerm) params.search = searchTerm;
    riskPatterns.list(params)
      .then(r => {
        const result = r.data;
        // API returns array directly (not paginated)
        if (Array.isArray(result)) {
          setData({ data: result, current_page: 1, last_page: 1 });
        } else {
          setData(result);
        }
      })
      .catch(err => console.error('Errore nel caricamento:', err))
      .finally(() => setLoading(false));
  }, [page, categoryFilter, searchTerm]);

  useEffect(() => { load(); }, [load]);

  // Reset page when filters change
  useEffect(() => { setPage(1); }, [categoryFilter, searchTerm]);

  // Open create modal
  const startCreate = () => {
    setIsEdit(false);
    setForm({ ...emptyForm });
    setFormError('');
    setShowModal(true);
  };

  // Open edit modal
  const startEdit = (pattern) => {
    setIsEdit(true);
    setForm({
      pattern_id: pattern.pattern_id || '',
      category: pattern.category || 'psychological',
      subcategory: pattern.subcategory || '',
      label: pattern.label || '',
      description: pattern.description || '',
      intent_of_abuser: pattern.intent_of_abuser || '',
      victim_impact: pattern.victim_impact || '',
      examples_positive: pattern.examples_positive || [],
      examples_borderline: pattern.examples_borderline || [],
      examples_negative: pattern.examples_negative || [],
      linguistic_markers: pattern.linguistic_markers || [],
      behavioral_markers: pattern.behavioral_markers || [],
      conversation_markers: pattern.conversation_markers || [],
      severity_base: pattern.severity_base ?? 3,
      requires_context: !!pattern.requires_context,
      requires_repetition: !!pattern.requires_repetition,
      requires_human_review: !!pattern.requires_human_review,
      handoff_recommended: !!pattern.handoff_recommended,
      emergency_trigger: !!pattern.emergency_trigger,
      boost_if_combined_with: pattern.boost_if_combined_with || [],
      suggested_response_modes: pattern.suggested_response_modes || [],
      is_active: pattern.is_active !== false,
      _id: pattern.id, // internal: DB id for update
    });
    setFormError('');
    setShowModal(true);
  };

  const closeModal = () => {
    setShowModal(false);
    setFormError('');
  };

  const handleSave = async () => {
    if (!form.pattern_id.trim()) { setFormError('Il Pattern ID e obbligatorio'); return; }
    if (!form.label.trim()) { setFormError('La label e obbligatoria'); return; }
    setSaving(true);
    setFormError('');
    try {
      const payload = { ...form };
      delete payload._id;
      if (isEdit) {
        await riskPatterns.update(form._id, payload);
      } else {
        await riskPatterns.create(payload);
      }
      closeModal();
      load();
    } catch (err) {
      setFormError(err.response?.data?.message || 'Errore nel salvataggio');
    } finally {
      setSaving(false);
    }
  };

  const handleToggleActive = async (pattern) => {
    try {
      await riskPatterns.update(pattern.id, { ...pattern, is_active: !pattern.is_active });
      load();
    } catch (err) {
      console.error('Errore nel toggle:', err);
    }
  };

  const confirmDelete = async () => {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      await riskPatterns.delete(deleteTarget.id);
      setDeleteTarget(null);
      load();
    } catch (err) {
      console.error('Errore nella cancellazione:', err);
    } finally {
      setDeleting(false);
    }
  };

  // Client-side search fallback (in case API doesn't support search param)
  const filtered = data.data;

  return (
    <div>
      {/* Header */}
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 24, flexWrap: 'wrap', gap: 12 }}>
        <h1 style={{ fontSize: 24, fontWeight: 700, margin: 0 }}>Pattern di Rischio</h1>
        <button onClick={startCreate} style={{
          display: 'flex', alignItems: 'center', gap: 8, padding: '11px 22px',
          borderRadius: 10, border: 'none', fontSize: 14, fontWeight: 600, cursor: 'pointer',
          background: 'linear-gradient(135deg, #6C3FA0, #8B5FBF)', color: '#fff',
          boxShadow: '0 4px 14px rgba(108,63,160,0.3)',
        }}>
          <Plus size={18} /> Nuovo Pattern
        </button>
      </div>

      {/* Filter bar */}
      <div style={{
        display: 'flex', gap: 12, marginBottom: 20, flexWrap: 'wrap', alignItems: 'center',
      }}>
        {/* Search */}
        <div style={{ position: 'relative', flex: 1, minWidth: 220 }}>
          <Search size={15} color="#9B8BB0" style={{ position: 'absolute', left: 12, top: '50%', transform: 'translateY(-50%)' }} />
          <input
            value={searchTerm}
            onChange={e => setSearchTerm(e.target.value)}
            placeholder="Cerca per label o pattern ID..."
            style={{ ...inputStyle, paddingLeft: 36 }}
          />
        </div>
        {/* Category filter */}
        <div style={{ position: 'relative', minWidth: 200 }}>
          <select
            value={categoryFilter}
            onChange={e => setCategoryFilter(e.target.value)}
            style={{ ...selectStyle, paddingRight: 32 }}
          >
            <option value="">Tutte le categorie</option>
            {CATEGORIES.map(c => <option key={c.value} value={c.value}>{c.label}</option>)}
          </select>
          <ChevronDown size={14} color="#9B8BB0" style={{ position: 'absolute', right: 12, top: '50%', transform: 'translateY(-50%)', pointerEvents: 'none' }} />
        </div>
      </div>

      {/* Pattern count */}
      <div style={{ fontSize: 12, color: '#9B8BB0', marginBottom: 16 }}>
        {filtered.length} pattern{filtered.length !== 1 ? '' : ''} trovati
        {loading && <span style={{ marginLeft: 8 }}>Caricamento...</span>}
      </div>

      {/* Pattern cards grid */}
      {filtered.length > 0 ? (
        <div style={{
          display: 'grid',
          gridTemplateColumns: 'repeat(auto-fill, minmax(320px, 1fr))',
          gap: 16, marginBottom: 24,
        }}>
          {filtered.map(p => (
            <PatternCard
              key={p.id || p.pattern_id}
              pattern={p}
              onEdit={startEdit}
              onDelete={setDeleteTarget}
              onToggleActive={handleToggleActive}
            />
          ))}
        </div>
      ) : (
        <div style={{
          background: '#1A1425', border: '1px solid #2D2440', borderRadius: 14,
          padding: 60, textAlign: 'center', color: '#9B8BB0',
        }}>
          <div style={{ fontSize: 40, marginBottom: 12 }}>&#8709;</div>
          <div style={{ fontSize: 15, fontWeight: 500 }}>Nessun pattern trovato</div>
          <div style={{ fontSize: 12, marginTop: 6 }}>
            {searchTerm || categoryFilter ? 'Prova a modificare i filtri di ricerca' : 'Crea il primo pattern per iniziare'}
          </div>
        </div>
      )}

      {/* Pagination */}
      {data.last_page > 1 && (
        <div style={{ display: 'flex', justifyContent: 'center', gap: 8, marginTop: 8 }}>
          {Array.from({ length: data.last_page }, (_, i) => i + 1).map(p => (
            <button key={p} onClick={() => setPage(p)} style={{
              padding: '8px 14px', borderRadius: 8, border: 'none', fontSize: 13, cursor: 'pointer',
              fontWeight: p === data.current_page ? 700 : 400,
              background: p === data.current_page ? '#6C3FA0' : '#251E33', color: '#E8E0F0',
              transition: 'background 0.15s',
            }}>{p}</button>
          ))}
        </div>
      )}

      {/* Full-screen edit/create modal */}
      {showModal && (
        <PatternModal
          form={form}
          setForm={setForm}
          isEdit={isEdit}
          onSave={handleSave}
          onClose={closeModal}
          saving={saving}
          error={formError}
        />
      )}

      {/* Delete confirmation dialog */}
      {deleteTarget && (
        <DeleteDialog
          pattern={deleteTarget}
          onConfirm={confirmDelete}
          onCancel={() => setDeleteTarget(null)}
        />
      )}
    </div>
  );
}
