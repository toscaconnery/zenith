import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { toast } from 'sonner';
import FisheryHeader from '../../components/FisheryHeader';

export default function FisheryAssignUser() {
  const navigate = useNavigate();
  const { id } = useParams();
  const [pool, setPool] = useState(null);
  const [email, setEmail] = useState('');
  const [saving, setSaving] = useState(false);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    fetch(`/api/v1/fishery/pool/${id}`, {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then(res => res.json())
      .then(data => {
        console.log(data)
        if (data.success) setPool(data.data);
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, [id])

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!email.trim()) return;

    setSaving(true);
    setError('');

    try {
      const res = await fetch('/api/v1/fishery/pool/assign-user', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Authorization: `Bearer ${localStorage.getItem('token')}`,
        },
        body: JSON.stringify({
          email: email.trim(),
          pool_id: id
        }),
      });

      const data = await res.json();
      console.log('---- data', data)

      if (!data.success) {
        setError(data.message || 'Gagal menambahkan user ke kolam.');
        return;
      }

      toast.success('User berhasil ditambahkan ke kolam!');

      navigate(`/fishery/pool/${id}`);
    } catch (err) {
      setError('Network error. Please try again.');
    } finally {
      setSaving(false);
    }
  };


  useEffect(() => {
    document.title = 'Tambah kolam';
  }, [])
  return (
    <>
      <FisheryHeader backTo="/fishery/pool"/>
      <div className="fishery-page">
        <div className="fishery-header mb-20">
          <div>
            <h1 style={{ marginTop: '8px' }}>Assign User</h1>
            <p>Tambahkan orang ke daftar pengurus kolam.</p>
          </div>
        </div>
        {
          loading ? (<p className="fishery-empty">Loading...</p>) : 
          pool?.name ? (
            <>
              <div>
                <span className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-green-100 text-green-700 font-semibold text-sm">
                  <span className="inline-block w-2 h-2 rounded-full bg-green-600 animate-pulse"></span>
                  {pool?.name}
                </span>
              </div>
              <form className="fishery-form mt-2" onSubmit={handleSubmit}>
                {error && <p className="fishery-error">{error}</p>}
                <div className="fishery-form-group">
                  <label htmlFor="name">Email user</label>
                  <input
                    id="email"
                    type="text"
                    value={email}
                    onChange={e => setEmail(e.target.value)}
                    required
                  />
                </div>
                <div className="fishery-form-actions">
                  <button type="button" className="fishery-btn-secondary" onClick={() => navigate(`/fishery/pool/${id}`)} disabled={saving}>
                    Batal
                  </button>
                  <button type="submit" className="fishery-add-btn" disabled={saving}>
                    {saving ? 'Memproses...' : 'Proses'}
                  </button>
                </div>
              </form>
            </>
          ) : (
          <p className="fishery-empty">Kolam tidak ditemukan.</p>
        )}
        
      </div>
    </>
  );
}