import { useState, useEffect } from 'react';
import { dashboard } from '../api/endpoints';
import { Users, FileSearch, TrendingUp, AlertTriangle } from 'lucide-react';
import { LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, PieChart, Pie, Cell } from 'recharts';

const RISK_COLORS = { none: '#6B7280', low: '#10B981', medium: '#F59E0B', high: '#F97316', critical: '#EF4444' };

function StatCard({ icon: Icon, label, value, color }) {
  return (
    <div style={{
      background: '#1A1425', border: '1px solid #2D2440', borderRadius: 12,
      padding: 20, display: 'flex', alignItems: 'center', gap: 16,
    }}>
      <div style={{
        width: 44, height: 44, borderRadius: 10, display: 'flex', alignItems: 'center', justifyContent: 'center',
        background: `${color}20`,
      }}>
        <Icon size={22} color={color} />
      </div>
      <div>
        <div style={{ fontSize: 13, color: '#9B8BB0' }}>{label}</div>
        <div style={{ fontSize: 24, fontWeight: 700, color: '#E8E0F0' }}>{value}</div>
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

      {/* Stat cards */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 16, marginBottom: 32 }}>
        <StatCard icon={Users} label="Utenti totali" value={stats.total_users} color="#8B5FBF" />
        <StatCard icon={FileSearch} label="Analisi oggi" value={stats.analyses_today} color="#10B981" />
        <StatCard icon={TrendingUp} label="Score medio" value={stats.avg_risk_score} color="#F59E0B" />
        <StatCard icon={AlertTriangle} label="Rischio critico" value={stats.risk_distribution.critical} color="#EF4444" />
      </div>

      {/* Charts */}
      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 16 }}>
        {/* Trend */}
        <div style={{ background: '#1A1425', border: '1px solid #2D2440', borderRadius: 12, padding: 20 }}>
          <h3 style={{ fontSize: 15, fontWeight: 600, marginBottom: 16, color: '#E8B4F8' }}>Analisi ultimi 30 giorni</h3>
          <ResponsiveContainer width="100%" height={280}>
            <LineChart data={trend?.analyses_trend || []}>
              <CartesianGrid strokeDasharray="3 3" stroke="#2D2440" />
              <XAxis dataKey="date" tick={{ fill: '#9B8BB0', fontSize: 11 }} tickFormatter={d => d?.slice(5)} />
              <YAxis tick={{ fill: '#9B8BB0', fontSize: 11 }} />
              <Tooltip contentStyle={{ background: '#251E33', border: '1px solid #2D2440', borderRadius: 8, color: '#E8E0F0' }} />
              <Line type="monotone" dataKey="count" stroke="#8B5FBF" strokeWidth={2} dot={false} />
            </LineChart>
          </ResponsiveContainer>
        </div>

        {/* Risk distribution pie */}
        <div style={{ background: '#1A1425', border: '1px solid #2D2440', borderRadius: 12, padding: 20 }}>
          <h3 style={{ fontSize: 15, fontWeight: 600, marginBottom: 16, color: '#E8B4F8' }}>Distribuzione rischio</h3>
          <ResponsiveContainer width="100%" height={280}>
            <PieChart>
              <Pie data={pieData} dataKey="value" nameKey="name" cx="50%" cy="50%"
                innerRadius={50} outerRadius={90} paddingAngle={3}>
                {pieData.map((entry) => (
                  <Cell key={entry.name} fill={RISK_COLORS[entry.name]} />
                ))}
              </Pie>
              <Tooltip contentStyle={{ background: '#251E33', border: '1px solid #2D2440', borderRadius: 8, color: '#E8E0F0' }} />
            </PieChart>
          </ResponsiveContainer>
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 12, justifyContent: 'center', marginTop: 8 }}>
            {Object.entries(RISK_COLORS).map(([name, color]) => (
              <div key={name} style={{ display: 'flex', alignItems: 'center', gap: 4, fontSize: 12, color: '#9B8BB0' }}>
                <div style={{ width: 8, height: 8, borderRadius: '50%', background: color }} />
                {name}
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}
