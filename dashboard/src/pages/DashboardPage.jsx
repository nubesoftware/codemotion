import { useState, useEffect } from 'react';
import { dashboard } from '../api/endpoints';
import { Users, UserCheck, FileSearch, Calendar, TrendingUp, Stethoscope, Star, MessageSquare, Percent, Award } from 'lucide-react';
import { LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, PieChart, Pie, Cell } from 'recharts';

const RISK_COLORS = { none: '#6B7280', low: '#10B981', medium: '#F59E0B', high: '#F97316', critical: '#EF4444' };
const RISK_LABELS = { none: 'Nessuno', low: 'Basso', medium: 'Medio', high: 'Alto', critical: 'Critico' };

function StatCard({ icon: Icon, label, value, color }) {
  return (
    <div style={{
      background: '#1A1425', border: '1px solid #2D2440', borderRadius: 12,
      padding: 16, display: 'flex', alignItems: 'center', gap: 14,
    }}>
      <div style={{
        width: 40, height: 40, borderRadius: 10, display: 'flex', alignItems: 'center', justifyContent: 'center',
        background: `${color}20`,
      }}>
        <Icon size={20} color={color} />
      </div>
      <div>
        <div style={{ fontSize: 12, color: '#9B8BB0' }}>{label}</div>
        <div style={{ fontSize: 22, fontWeight: 700, color: '#E8E0F0' }}>{value}</div>
      </div>
    </div>
  );
}

function PanelCard({ title, children }) {
  return (
    <div style={{ background: '#1A1425', border: '1px solid #2D2440', borderRadius: 12, padding: 20 }}>
      <h3 style={{ fontSize: 15, fontWeight: 600, marginBottom: 16, color: '#E8B4F8' }}>{title}</h3>
      {children}
    </div>
  );
}

function StarRating({ rating }) {
  const full = Math.floor(rating);
  const half = rating - full >= 0.5;
  return (
    <span style={{ display: 'inline-flex', alignItems: 'center', gap: 2, color: '#F59E0B', fontSize: 13 }}>
      {'★'.repeat(full)}
      {half && '½'}
      <span style={{ color: '#9B8BB0', marginLeft: 4, fontSize: 12 }}>{rating.toFixed(1)}</span>
    </span>
  );
}

function ConsultationStat({ icon: Icon, label, value, color }) {
  return (
    <div style={{ display: 'flex', alignItems: 'center', gap: 12, padding: '10px 0', borderBottom: '1px solid #2D2440' }}>
      <div style={{
        width: 36, height: 36, borderRadius: 8, display: 'flex', alignItems: 'center', justifyContent: 'center',
        background: `${color}20`,
      }}>
        <Icon size={18} color={color} />
      </div>
      <div style={{ flex: 1 }}>
        <div style={{ fontSize: 12, color: '#9B8BB0' }}>{label}</div>
        <div style={{ fontSize: 18, fontWeight: 700, color: '#E8E0F0' }}>{value}</div>
      </div>
    </div>
  );
}

export default function DashboardPage() {
  const [stats, setStats] = useState(null);
  const [trend, setTrend] = useState(null);

  useEffect(() => {
    dashboard.stats().then(r => setStats(r.data));
    dashboard.trend().then(r => setTrend(r.data));
  }, []);

  if (!stats) return <div style={{ color: '#9B8BB0' }}>Caricamento...</div>;

  const pieData = Object.entries(stats.risk_distribution)
    .filter(([, v]) => v > 0)
    .map(([name, value]) => ({ name, value }));

  return (
    <div>
      <h1 style={{ fontSize: 24, fontWeight: 700, marginBottom: 24 }}>Dashboard</h1>

      {/* Row 1: 6 stat cards, 3 per row */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 14, marginBottom: 24 }}>
        <StatCard icon={Users} label="Utenti totali" value={stats.total_users} color="#8B5FBF" />
        <StatCard icon={UserCheck} label="Attivi 7gg" value={stats.active_users_7d} color="#6366F1" />
        <StatCard icon={FileSearch} label="Analisi totali" value={stats.total_analyses} color="#10B981" />
        <StatCard icon={Calendar} label="Analisi 7gg" value={stats.analyses_7d} color="#14B8A6" />
        <StatCard icon={TrendingUp} label="Score medio rischio" value={stats.avg_risk_score} color="#F59E0B" />
        <StatCard icon={Stethoscope} label="Specialisti disponibili" value={stats.available_specialists} color="#EC4899" />
      </div>

      {/* Row 2: Line chart + Pie chart */}
      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 16, marginBottom: 24 }}>
        <PanelCard title="Analisi ultimi 30 giorni">
          <ResponsiveContainer width="100%" height={280}>
            <LineChart data={trend?.analyses_trend || []}>
              <CartesianGrid strokeDasharray="3 3" stroke="#2D2440" />
              <XAxis dataKey="date" tick={{ fill: '#9B8BB0', fontSize: 11 }} tickFormatter={d => d?.slice(5)} />
              <YAxis tick={{ fill: '#9B8BB0', fontSize: 11 }} />
              <Tooltip contentStyle={{ background: '#251E33', border: '1px solid #2D2440', borderRadius: 8, color: '#E8E0F0' }} />
              <Line type="monotone" dataKey="count" stroke="#8B5FBF" strokeWidth={2} dot={false} />
            </LineChart>
          </ResponsiveContainer>
        </PanelCard>

        <PanelCard title="Distribuzione rischio">
          <ResponsiveContainer width="100%" height={220}>
            <PieChart>
              <Pie data={pieData} dataKey="value" nameKey="name" cx="50%" cy="50%"
                innerRadius={45} outerRadius={85} paddingAngle={3}>
                {pieData.map((entry) => (
                  <Cell key={entry.name} fill={RISK_COLORS[entry.name]} />
                ))}
              </Pie>
              <Tooltip
                contentStyle={{ background: '#251E33', border: '1px solid #2D2440', borderRadius: 8, color: '#E8E0F0' }}
                formatter={(value, name) => [value, RISK_LABELS[name] || name]}
              />
            </PieChart>
          </ResponsiveContainer>
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 10, justifyContent: 'center', marginTop: 8 }}>
            {Object.entries(RISK_COLORS).map(([name, color]) => (
              <div key={name} style={{ display: 'flex', alignItems: 'center', gap: 4, fontSize: 11, color: '#9B8BB0' }}>
                <div style={{ width: 8, height: 8, borderRadius: '50%', background: color }} />
                {RISK_LABELS[name]}
              </div>
            ))}
          </div>
        </PanelCard>
      </div>

      {/* Row 3: Consultation stats + Top specialists */}
      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16 }}>
        <PanelCard title="Consulenze">
          <ConsultationStat icon={MessageSquare} label="Totali" value={stats.total_consultations} color="#8B5FBF" />
          <ConsultationStat icon={TrendingUp} label="Attive" value={stats.active_consultations} color="#10B981" />
          <ConsultationStat icon={Star} label="Rating medio" value={stats.avg_specialist_rating} color="#F59E0B" />
          <ConsultationStat icon={Percent} label="Conversion rate" value={`${stats.consultation_conversion}%`} color="#6366F1" />
        </PanelCard>

        <PanelCard title="Top 5 Specialisti">
          {(stats.top_specialists || []).length === 0 ? (
            <div style={{ color: '#9B8BB0', fontSize: 13 }}>Nessuno specialista disponibile</div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 0 }}>
              {stats.top_specialists.map((s, i) => (
                <div key={s.id} style={{
                  display: 'flex', alignItems: 'center', gap: 12, padding: '10px 0',
                  borderBottom: i < stats.top_specialists.length - 1 ? '1px solid #2D2440' : 'none',
                }}>
                  <div style={{
                    width: 28, height: 28, borderRadius: '50%', display: 'flex', alignItems: 'center', justifyContent: 'center',
                    background: i === 0 ? '#F59E0B20' : '#2D2440', color: i === 0 ? '#F59E0B' : '#9B8BB0',
                    fontSize: 13, fontWeight: 700,
                  }}>
                    {i === 0 ? <Award size={15} /> : i + 1}
                  </div>
                  <div style={{ flex: 1, minWidth: 0 }}>
                    <div style={{ fontSize: 13, fontWeight: 600, color: '#E8E0F0', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
                      {s.name}
                    </div>
                    <StarRating rating={s.rating} />
                  </div>
                  <div style={{ textAlign: 'right', flexShrink: 0 }}>
                    <div style={{ fontSize: 12, color: '#9B8BB0' }}>{s.consultations} consulenze</div>
                    <div style={{ fontSize: 11, color: '#6B7280' }}>Risposta: {s.response_rate}%</div>
                  </div>
                </div>
              ))}
            </div>
          )}
        </PanelCard>
      </div>
    </div>
  );
}
