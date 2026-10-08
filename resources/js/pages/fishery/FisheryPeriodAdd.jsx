import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import FisheryHeader from '../../components/FisheryHeader';
import { formatDateShort } from '../../utils/formatter';

export default function FisheryPeriodAdd() {
  const navigate = useNavigate();

  const [label, setLabel] = useState('');
  const [seedDate, setSeedDate] = useState(
    new Date().toISOString().split('T')[0]
  );
  const [seedCount, setSeedCount] = useState('');
  const [seedPrice, setSeedPrice] = useState('');

  const [selectedCycles, setSelectedCycles] = useState([]);

  const [loading, setLoading] = useState(true);

  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const [cycleList, setCycleList] = useState([]);

  const availableCycles = cycleList.filter(
    (c) => !selectedCycles.some((s) => s.id === c.id)
  );

  const handleCycleSelect = (cycleId) => {
    const cycle = cycleList.find((c) => String(c.id) === cycleId);

    if (!cycle || selectedCycles.some((s) => s.id === cycle.id)) {
      return;
    }

    setSelectedCycles((prev) => [...prev, cycle]);
  };

  const handleCycleRemove = (cycleId) => {
    setSelectedCycles((prev) => prev.filter((c) => c.id !== cycleId));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();

    if (!label) {
      setError('Label tidak boleh kosong.');
      return;
    }

    setSaving(true);
    setError('');

    try {
      const res = await fetch('/api/v1/fishery/period/add', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Authorization: `Bearer ${localStorage.getItem('token')}`,
        },
        body: JSON.stringify({ 
          label: label,
          selected_cycles: selectedCycles,
        }),
      });

      const data = await res.json();

      if (!data.success) {
        setError(data.message || 'Gagal menambahkan siklus.');
        return;
      }

      navigate('/fishery/period');
    } catch (err) {
      setError('Network error. Please try again.');
    } finally {
      setSaving(false);
    }
  };

  useEffect(() => {
    document.title = 'Tambah Periode';
  }, [])

  useEffect(() => {
    fetch('/api/v1/fishery/period/available-cycle', {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          const cycleOptions = data.data.map( (c) => ({
            'id': c.id,
            'label': c.label,
            'seed_date': c.seed_date,
            'end_date': c.end_date
          }))
          setCycleList(cycleOptions);
        }
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, []);

  return (
    <>
      <FisheryHeader backTo="/fishery/period/list"/>
      <div className="fishery-page">
        <div className="fishery-header mb-20">
          <div>
            <h1 style={{ marginTop: '8px' }}>Tambah Periode</h1>
            <p>Tambahkan periode baru untuk pembuatan laporan periode.</p>
          </div>
        </div>

        {
          loading ? 
          (<p className="fishery-empty">Loading...</p>) 
          : 
          (
            <div>
              <form className="fishery-form" onSubmit={handleSubmit}>
                {error && <p className="fishery-error">{error}</p>}

                <div className="fishery-form-group">
                  <label htmlFor="label">Label</label>
                  <input
                    id="label"
                    type="text"
                    value={label}
                    onChange={e => setLabel(e.target.value)}
                    required
                  />
                </div>

                

                <div className="fishery-form-group">
                  <label htmlFor="cycle_id">Pilih Siklus Kolam</label>
                  <select name="cycle_id" id="cycle_id" value="" onChange={e => handleCycleSelect(e.target.value)}>
                    <option value=""></option>
                    {
                      availableCycles.map((p) => (
                        <option key={p.id} value={p.id}>{p.label}</option>
                      ))
                    }
                  </select>
                </div>

                <div className="fishery-form-group">
                  {selectedCycles.length === 0 ? (
                    <p className="fishery-empty">Belum ada siklus yang dipilih.</p>
                  ) : (
                    <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
                      {selectedCycles.map((c) => (
                        <span
                          key={c.id}
                          className="timeline-schedule-chip"
                          style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '6px 10px', fontSize: '13px' }}
                        >
                          {c.label}
                          <span style={{ color: '#94a3b8' }}>{formatDateShort(c.seed_date)} - {formatDateShort(c.end_date)}</span>
                          <button
                            type="button"
                            className="fishery-schedule-remove"
                            onClick={() => handleCycleRemove(c.id)}
                            aria-label={`Hapus ${c.label}`}
                          >
                            &times;
                          </button>
                        </span>
                      ))}
                    </div>
                  )}
                </div>

                <div className="fishery-form-actions">
                  <button type="button" className="fishery-btn-secondary" onClick={() => navigate('/fishery/cycle')} disabled={saving}>
                    Batal
                  </button>
                  <button type="submit" className="fishery-add-btn" disabled={saving}>
                    {saving ? 'Menyimpan...' : 'Simpan'}
                  </button>
                </div>
              </form>
            </div>
          )
        }
      </div>
    </>
  );
}