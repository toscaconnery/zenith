import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import FisheryHeader from '../../components/FisheryHeader';
import { toast } from 'sonner';

export default function FisheryUserUpdatePassword() {
  const navigate = useNavigate();
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');

  const [passwordError, setPasswordError] = useState('');
  const [confirmPasswordError, setConfirmPasswordError] = useState('');

  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const handleSubmit = async (e) => {
    e.preventDefault();

    setPasswordError('');
    setConfirmPasswordError('');

    const cleanPassword = password.trim();
    const cleanConfirmPassword = confirmPassword.trim();

    if (!cleanPassword) {
      setPasswordError('Password tidak boleh kosong');
      return;
    }

    if (!cleanConfirmPassword) {
      setConfirmPasswordError('Konfirmasi password tidak boleh kosong.');
      return;
    }

    if (cleanPassword !== cleanConfirmPassword) {
      setConfirmPasswordError('Konfirmasi password harus sama dengan password.');
      return;
    }

    setSaving(true);
    setError('');

    try {
      const res = await fetch('/api/v1/fishery/user/update-password', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Authorization: `Bearer ${localStorage.getItem('token')}`,
        },
        body: JSON.stringify({ 
          password: cleanPassword,
        }),
      });

      const data = await res.json();

      if (!data.success) {
        setError(data.message || 'Gagal mengupdate password.');
        return;
      }

      toast.success('Password changed');

      navigate('/fishery/profile');
    } catch (err) {
      setError('Network error. Please try again.');
    } finally {
      setSaving(false);
    }
  };

  const fetchUserData = async () => {
    try {
        
    } catch (error) {
        setError('Network error. Please try again.');
    }
  }

  useEffect(() => {
    document.title = 'Change Password';
  }, [])

  return (
    <>
      <FisheryHeader backTo="/fishery/pool"/>
      <div className="fishery-page">
        <div className="fishery-header mb-20">
          <div>
            <h1 style={{ marginTop: '8px' }}>Ganti Password</h1>
          </div>
        </div>

        <form className="fishery-form" onSubmit={handleSubmit}>
          {error && <p className="fishery-error">{error}</p>}

          <div className="fishery-form-group">
            <label htmlFor="name">Password</label>
            <input
              id="password"
              type="text"
              value={password}
              onChange={e => setPassword(e.target.value)}
              required
            />
          </div>
          {passwordError && <p className="fishery-error">{passwordError}</p>}

          <div className="fishery-form-group">
            <label htmlFor="name">Confirm Password</label>
            <input
              id="confirm_password"
              type="text"
              value={confirmPassword}
              onChange={e => setConfirmPassword(e.target.value)}
              required
            />
          </div>
          {confirmPasswordError && <p className="fishery-error">{confirmPasswordError}</p>}

          <div className="fishery-form-actions">
            <button type="button" className="fishery-btn-secondary" onClick={() => navigate('/fishery/user/profile')} disabled={saving}>
              Batal
            </button>
            <button type="submit" className="fishery-add-btn" disabled={saving}>
              {saving ? 'Menyimpan...' : 'Simpan'}
            </button>
          </div>
        </form>
      </div>
    </>
  );
}