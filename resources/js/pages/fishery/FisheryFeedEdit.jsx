import { useState, useEffect } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import FisheryHeader from '../../components/FisheryHeader';
import { toast } from 'sonner';
import SpinnerLoader from '../../components/Misc/SpinnerLoader';

export default function FisheryFeedEdit() {
  const { id } = useParams();
  const navigate = useNavigate();
  const [loading, setLoading] = useState(true);
  const [name, setName] = useState('');
  const [type, setType] = useState('sink');
  const [weight, setWeight] = useState(0);
  const [saving, setSaving] = useState(false);
  const [weightError, setWeightError] = useState('');
  const [error, setError] = useState('');

  const setFeed = (feed) => {
    setName(feed.name);
    setType(feed.type);
    setWeight(feed.weight);
  }

  useEffect(() => {
    fetch(`/api/v1/fishery/feed/${id}`, {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) setFeed(data.data);
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, [id])

  const handleWeightChange = (w) => {
    setWeightError('');
    const cleanValue = w.replace(/^0+(?=\d)/, '');
    setWeight(cleanValue)
  }

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!name.trim()) {
      setError('Nama tidak boleh kosong.');
      return;
    } 

    if (weight <= 0) {
      setWeightError('Masukkan berat pakan.');
      return;
    }

    setSaving(true);
    setError('');

    try {
      const res = await fetch('/api/v1/fishery/feed/edit', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Authorization: `Bearer ${localStorage.getItem('token')}`,
        },
        body: JSON.stringify({ 
          id: id,
          name: name.trim(),
          type: type,
          weight: weight
        }),
      });

      const data = await res.json();

      if (!data.success) {
        setError(data.message || 'Gagal mengedit pakan.');
        return;
      }

      toast.success('Berhasil mengedit pakan.');
      navigate('/fishery/feed');
    } catch (err) {
      setError('Network error. Please try again.');
    } finally {
      setSaving(false);
    }
  };

  useEffect(() => {
    document.title = 'Tambah Pakan';
  }, [])
  return (
    <>
      <FisheryHeader backTo="/fishery/feed"/>
      <div className="fishery-page">
        <div className="fishery-header mb-20">
          <div>
            <h1 style={{ marginTop: '8px' }}>Edit Pakan</h1>
            <p>Tambahkan pakan baru untuk digunakan.</p>
          </div>
        </div>

        {
          loading ? (
            <SpinnerLoader text={'Memuat data pakan...'}/>
          ) : (
            <form className="fishery-form" onSubmit={handleSubmit}>
              {error && <p className="fishery-error">{error}</p>}
              <div className="fishery-form-group">
                <label htmlFor="name">Nama pakan</label>
                <input
                  id="name"
                  type="text"
                  value={name}
                  onChange={e => setName(e.target.value)}
                  required
                />
              </div>
              <div className="fishery-form-group">
                <label>Tipe</label>
                <div className="fishery-radio-group">
                  <label
                    className={`fishery-radio-option ${type === 'sink' ? 'active' : ''}`}
                    htmlFor="type-sink"
                  >
                    <input
                      id="type-sink"
                      type="radio"
                      name="type"
                      value="sink"
                      checked={type === 'sink'}
                      onChange={() => setType('sink')}
                    />
                    Tenggelam
                  </label>
                  <label
                    className={`fishery-radio-option ${type === 'float' ? 'active' : ''}`}
                    htmlFor="type-float"
                  >
                    <input
                      id="type-float"
                      type="radio"
                      name="type"
                      value="float"
                      checked={type === 'float'}
                      onChange={() => setType('float')}
                    />
                    Mengapung
                  </label>
                </div>
              </div>
              <div className="fishery-form-group">
                <label htmlFor="weight">Berat (kg)</label>
                <input
                  id="weight"
                  type="number"
                  value={weight}
                  min={0}
                  onChange={e => handleWeightChange(e.target.value)}
                  required
                />
              </div>
              {weightError && <p className="fishery-error">{weightError}</p>}
              <div className="fishery-form-actions">
                <button type="button" className="fishery-btn-secondary" onClick={() => navigate('/fishery/feed')} disabled={saving}>
                  Batal
                </button>
                <button type="submit" className="fishery-add-btn" disabled={saving}>
                  {saving ? 'Menyimpan...' : 'Simpan'}
                </button>
              </div>
            </form>
          )
        }

      </div>
    </>
  );
}