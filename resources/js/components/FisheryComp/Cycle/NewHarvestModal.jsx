import { useState, useEffect } from 'react';
import { toast } from 'sonner';

const getDefaultForm = () => ({
  label: ''
});

export default function NewHarvestModal({
  open,
  cycleId,
  onClose,
  onSaved,
}) {
  const [form, setForm] = useState(getDefaultForm());
  const [error, setError] = useState('');

  useEffect(() => {
    if (!open) return;

    setForm(getDefaultForm());

    setError('');
  }, [open]);

  async function handleSubmit(e) {
    e.preventDefault();
    
    const params = {
      pool_cycle_id: cycleId,
      label: form.label,
      price: 0,
      scale: 45
    }

    try {
      const res = await fetch('/api/v1/fishery/harvest/new',
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${localStorage.getItem('token')}`,
          },
          body: JSON.stringify(params),
        }
      );

      const json = await res.json();

      if (!json.success) {
        setError(json.message || 'Gagal menyimpan panen.');
        toast.error(json.message || 'Gagal menyimpan panen.');
        return;
      }

      if (json?.data) {
        onSaved(json.data.harvest)
      }
      onClose();

      toast.success('Panen berhasil ditambahkan diperbarui');

    } catch (err) {
      console.error(err);
      setError('Terjadi kesalahan. Silakan coba lagi.');
      toast.error('Terjadi kesalahan. Silakan coba lagi.');
    }
  }

  if (!open) return null;

  return (
    <div className="fishery-modal-overlay" onClick={onClose}>
      <div className="fishery-modal" onClick={e => e.stopPropagation()}>
        <div className="fishery-modal-header">
          <h2>Tambah panen baru ke kolam</h2>
          <button className="fishery-modal-close" onClick={onClose}>&times;</button>
        </div>
        <form className="fishery-form" onSubmit={handleSubmit}>
          {error && <p className="fishery-error">{error}</p>}

          <div className="fishery-form-row">
            <div className="fishery-form-group">
              <label htmlFor="harvest-units">Label</label>
              <input
                className="plain-number"
                id="harvest-units"
                value={form.label}
                onChange={e => {
                  const cleanValue = e.target.value.trim();
                  setForm({ ...form, label: cleanValue });
                }}
                required
              />
            </div>
          </div>

          <div className="fishery-form-actions">
            <button type="button" className="fishery-btn-secondary" onClick={onClose}>
              Batal
            </button>
            <button type="submit" className="fishery-add-btn">
              Simpan
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}