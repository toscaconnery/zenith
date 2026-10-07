import { useState, useEffect } from 'react';
import FisheryHeader from '../../components/FisheryHeader';

export default function FisheryUserProfile() {
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');

  const [loading, setLoading] = useState(true);

  useEffect(() => {
    document.title = 'Profil User';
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
            <h1 style={{ marginTop: '8px' }}>Profil User</h1>
          </div>
        </div>

        {
          loading ? (
            <>
              <div className="spinner-loader"></div>
            </>
          ) : (
            <>
              <div className="fishery-form-group">
                <label htmlFor="name">Nama</label>
                <div>{name}</div>
              </div>

              <div className="fishery-form-group">
                <label htmlFor="name">Email</label>
                <div>{email}</div>
              </div>
            </>
          )
        }

        
        <div><a href="/fishery/user/update-profile" className="change-password-link">Update Profil</a></div>
        <div><a href="/fishery/user/update-password" className="change-password-link">Ganti password</a></div>

      </div>
    </>
  );
}