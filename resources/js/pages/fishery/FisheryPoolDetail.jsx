import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';

import FisheryHeader from '../../components/FisheryHeader';
import FxButton from '../../components/Misc/FxButton';
import { UserPlus } from 'lucide-react';


export default function FisheryPoolDetail() {
  const navigate = useNavigate();
  const { id } = useParams();
  const [pool, setPool] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetch(`/api/v1/fishery/pool/${id}`, {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) setPool(data.data);
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, [id])

  useEffect(() => {
    document.title = 'Detail Kolam';
  }, [])

  const goToAssignUserToPoolPage = () => {

  }


  return (
    <>
      <FisheryHeader backTo="/fishery/pool"/>
      <div className="fishery-page">
        <div className="fishery-header mb-20">
          <h1>{pool?.name}</h1>
          {/* <p>{pool?.status === 'active' ? 'Kolam aktif' : 'Kolam nonaktif'}</p> */}
        </div>

        {loading ? (
          <p className="fishery-empty">Loading...</p>
        ) : pool?.name ? (
          <div className="fishery-grid">
            <div className="fishery-card-detail">
              <div className="fishery-row-div">
                <span>Nama</span>
                <span>{pool.name}</span>
              </div>
              {/* <div className="fishery-row-div">
                <span>Status</span>
                <span>{pool.status}</span>
              </div> */}
              <div className="fishery-row-div">
                <span>Dibuat pada</span>
                <span>{new Date(pool.created_at).toLocaleDateString('id-ID')}</span>
              </div>

              <FxButton
                label={"Tambahkan hak akses"}
                action={() => navigate(`/fishery/pool/assign/${id}`)}
                icon={<UserPlus size={15}/>}
                additionalClass={"mt-2"}
                // type={"danger"}
              />
              
            </div>
          </div>
        ) : (
          <p className="fishery-empty">Kolam tidak ditemukan.</p>
        )}

      </div>
    </>
  );
}
