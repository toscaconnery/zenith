import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import FisheryHeader from '../../components/FisheryHeader';
import { toast } from 'sonner';

export default function FisheryUserUpdateProfile() {
  const navigate = useNavigate();
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');

  const [nameError, setNameError] = useState('');
  const [emailError, setEmailError] = useState('');

  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const [loading, setLoading] = useState(true);

  function isValidEmail(email) {
    // Standard regex for basic RFC 5322 compliance
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    return emailRegex.test(email);
  }

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!name.trim()) {
      setNameError('Nama tidak boleh kosong.');
      return;
    } 

    if (!email.trim()) {
        setEmailError('Email tidak boleh kosong.');
    }

    if (!isValidEmail(email.trim())) {
        setEmailError('Email tidak valid.');
    }

    setSaving(true);
    setError('');

    try {
      const res = await fetch('/api/v1/fishery/user/update-profile', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Authorization: `Bearer ${localStorage.getItem('token')}`,
        },
        body: JSON.stringify({ 
          name: name.trim(),
          email: email.trim(),
        }),
      });

      const data = await res.json();

      if (!data.success) {
        setError(data.message || 'Gagal mengupdate user.');
        return;
      }

      toast.success('Profile updated');

      navigate('/fishery/user/profile');
    } catch (err) {
      setError('Network error. Please try again.');
    } finally {
      setSaving(false);
    }
  };

  useEffect(() => {
    document.title = 'Update Profil';
  }, [])

  useEffect(() => {
    fetch('/api/v1/fishery/user/profile', {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          setName(data.data?.name);
          setEmail(data.data?.email)
        };
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, []);
  return (
    <>
      <FisheryHeader backTo="/fishery/pool"/>
      <div className="fishery-page">
        <div className="fishery-header mb-20">
          <div>
            <h1 style={{ marginTop: '8px' }}>Update Profil</h1>
          </div>
        </div>
        {
          loading ? (
            <>
                <div className="spinner-loader"></div>
            </>
          ) : (
            <>
              <form className="fishery-form" onSubmit={handleSubmit}>
                {error && <p className="fishery-error">{error}</p>}
                <div className="fishery-form-group">
                  <label htmlFor="name">Nama</label>
                  <input
                    id="name"
                    type="text"
                    value={name}
                    onChange={e => setName(e.target.value)}
                    required
                  />
                </div>
                {nameError && <p className="fishery-error">{nameError}</p>}

                <div className="fishery-form-group">
                  <label htmlFor="name">Email</label>
                  <input
                    id="email"
                    type="text"
                    value={email}
                    onChange={e => setEmail(e.target.value)}
                    required
                  />
                </div>
                {emailError && <p className="fishery-error">{emailError}</p>}
                
                <div className="fishery-form-actions">
                  <button type="button" className="fishery-btn-secondary" onClick={() => navigate('/fishery/user/profile')} disabled={saving}>
                    Batal
                  </button>
                  <button type="submit" className="fishery-add-btn" disabled={saving}>
                    {saving ? 'Menyimpan...' : 'Simpan'}
                  </button>
                </div>
              </form>
            </>
          )
        }

      </div>
    </>
  );
}