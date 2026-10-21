import { useState, useEffect } from 'react';
import { toast } from 'sonner';

const getDefaultForm = () => ({
  scale: 0
});

export default function HarvestScaleModal({
  open,
  scale,
  harvest,
  cycleId,
  onClose,
  onSaved,
}) {
  const [form, setForm] = useState(getDefaultForm());
  const [error, setError] = useState('');

  useEffect(() => {
    if (!open) return;

    if (scale) {
      setForm({
        scale: scale
      });
    } else {
      setForm(getDefaultForm());
    }

    setError('');
  }, [open, scale]);

  async function handleSubmit(e) {
    e.preventDefault();

    if (Number.isNaN(form.scale)) 
    {
      setError('Kesalahan pada formulir.');
      return;
    }

    try {
      const res = await fetch('/api/v1/fishery/harvest-scale',
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${localStorage.getItem('token')}`,
          },
          body: JSON.stringify({
            harvest_id: harvest.id,
            scale: form.scale,
            pool_cycle_id: cycleId,
          }),
        }
      );

      const json = await res.json();
      
      if (!json.success) {
        setError(json.message || 'Gagal mengubah skala timbangan panen.');
        toast.error(json.message || 'Gagal mengubah skala timbangan panen.');
        return;
      }

      const numberScale = Number(form.scale);

      const updatedHarvest = {
        scale: numberScale
      }

      onSaved(updatedHarvest);
      onClose();

      toast.success('Skala timbangan berhasil diperbarui');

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
          <h2>Update berat timbangan ikan</h2>
          <button className="fishery-modal-close" onClick={onClose}>&times;</button>
        </div>
        <h3 className="mb-2 font-bold">{harvest.label}</h3>
        <form className="fishery-form" onSubmit={handleSubmit}>
          {error && <p className="fishery-error">{error}</p>}

          <div className="fishery-form-row">
            <div className="fishery-form-group">
              <label htmlFor="harvest-units">Berat 1 timbangan</label>
              <input
                className="plain-number"
                id="harvest-units"
                type="number"
                min="0"
                value={form.scale}
                onChange={e => {
                  const cleanValue = e.target.value.replace(/^0+(?=\d)/, '');
                  setForm({ ...form, scale: cleanValue });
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