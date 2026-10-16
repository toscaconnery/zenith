import { useState, useEffect } from 'react';
import { toast } from 'sonner';

const getDefaultForm = () => ({
  weight: 0
});

export default function HarvestWeightScaleModal({
  open,
  weight,
  harvest,
  cycleId,
  onClose,
  onSaved,
  category,
}) {
  const [form, setForm] = useState(getDefaultForm());
  const [error, setError] = useState('');

  useEffect(() => {
    if (!open) return;

    if (weight) {
      setForm({
        weight: weight
      });
    } else {
      setForm(getDefaultForm());
    }

    setError('');
  }, [open, weight]);

  async function handleSubmit(e) {
    e.preventDefault();

    if (Number.isNaN(form.weight)) 
    {
      setError('Kesalahan pada form.');
      return;
    }

    try {
      const res = await fetch('/api/v1/fishery/harvest-weight-scale',
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${localStorage.getItem('token')}`,
          },
          body: JSON.stringify({
            harvest_id: harvest.id,
            category: category,
            weight: form.weight,
            pool_cycle_id: cycleId,
          }),
        }
      );

      const json = await res.json();

      const numberWeight = Number(form?.weight)
      if (!json.success) {
        setError(json.message || 'Gagal menyimpan timbangan panen.');
        toast.error(json.message || 'Gagal menyimpan timbangan panen.');
        return;
      }

      const updatedHarvest = {
        adult_scale: category === 'besar' ? numberWeight : harvest.adult_scale,
        smoked_scale: category === 'salai' ? numberWeight : harvest.smoked_scale,
        transfer_scale: category === 'langsir' ? numberWeight : harvest.transfer_scale
      }

      onSaved(updatedHarvest);
      onClose();

      toast.success('Timbangan berhasil diperbarui');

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
          <h2>Update berat timbangan ikan {category}</h2>
          <button className="fishery-modal-close" onClick={onClose}>&times;</button>
        </div>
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
                value={form.weight}
                onChange={e => {
                  const cleanValue = e.target.value.replace(/^0+(?=\d)/, '');
                  setForm({ ...form, weight: cleanValue });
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