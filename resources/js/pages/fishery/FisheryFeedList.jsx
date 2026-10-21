import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { toast } from 'sonner';
import FisheryHeader from '../../components/FisheryHeader';
import { 
  WavesArrowUp,
  WavesArrowDown,
  Pencil,
  Trash,
  Plus,
} from 'lucide-react';
import FxButton from '../../components/Misc/FxButton';


export default function FisheryFeedList() {
  const navigate = useNavigate();
  const [feeds, setFeeds] = useState([]);
  const [loading, setLoading] = useState(true);
  const [isEditing, setIsEditing] = useState(false);
  const [showDeleteModal, setShowDeleteModal] = useState(false);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);
  const [deleteError, setDeleteError] = useState('');

  useEffect(() => {
    fetch('/api/v1/fishery/feed/list', {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) setFeeds(data.data);
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    document.title = 'Daftar Pakan';
  }, [])

  function toggleIsEditing() {
    const currentIsEditing = isEditing
    setIsEditing(!currentIsEditing)
  }

  function deleteFeed(id) {
    setDeleteTarget(id);
    setDeleteError('');
    setShowDeleteModal(true);
  }

  async function confirmDelete() {
    if (!deleteTarget) return;

    setDeleting(true);
    setDeleteError('');

    try {
      const res = await fetch(`/api/v1/fishery/feed/${deleteTarget}`, {
        method: 'DELETE',
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      });
      const data = await res.json();

      if (!data.success) {
        setDeleteError(data.message || 'Failed to delete fishery.');
        return;
      }

      setFeeds(prev => prev.filter(p => p.id != deleteTarget));
      setShowDeleteModal(false);
      setDeleteTarget(null);
      toast.success('Fishery deleted');
    } catch {
      setDeleteError('Network error. Please try again.');
    } finally {
      setDeleting(false);
    }
  }

  function cancelDelete() {
    setShowDeleteModal(false);
    setDeleteTarget(null);
    setDeleteError('');
  }

  function editFeed(id) {
    navigate(`/fishery/feed/edit/${id}`);
  }

  return (
    <>
      <FisheryHeader />
      <div className="fishery-page">
        <div className="fishery-header">
          <h1>Pakan Ikan</h1>
        </div>

        <div className="fishery-header-button">
          <FxButton
            label=""
            icon={<Plus size={18}/>}
            action={() => navigate('/fishery/feed/add')}
            big={true}
          />
          <FxButton
            label=""
            icon={<Pencil size={18}/>}
            action={() => toggleIsEditing()}
            big={true}
          />
        </div>

        {!loading && feeds.length > 0 && (
          <div className="fishery-stats">
            <div className="fishery-stat-card">
              <div className="stat-value">{feeds.length}</div>
              <div className="stat-label">Pakan</div>
            </div>
          </div>
        )}

        {loading ? (
          <p className="fishery-empty">Loading...</p>
        ) : feeds.length === 0 ? (
          <p className="fishery-empty">Belum ada pakan. Silahkan tambah pakan baru.</p>
        ) : (
          <div className="fishery-grid">
            {feeds.map(p => (
              <div key={p.id} className="fishery-card" onClick={() => navigate(`/fishery/feed/${p.id}`)}>
                <h3 className="fishery-card-title">{p.name}</h3>
                <div className="fishery-row-div">
                  {
                    !isEditing ? (
                      <>
                        <div className="fishery-card-area">{p.weight}kg</div>
                        <div className={`fishery-card-area ${p.type === 'float' ? 'float-indicator' : 'sink-indicator'}`}>
                          {
                            p.type === 'float' ? <WavesArrowUp /> : <WavesArrowDown />
                          }
                        </div>
                      </>
                    ) : <></>
                  }
                  {
                    isEditing ? (
                      <FxButton
                        label={""}
                        icon={<Pencil size={18} />}
                        action={(e) => {
                          e.stopPropagation();
                          editFeed(p.id);
                        }}
                        type="green"
                      />
                    ) : <></>
                  }
                  {
                    isEditing ? (
                      <FxButton
                        label={""}
                        icon={<Trash size={18} />}
                        action={(e) => {
                          e.stopPropagation();
                          deleteFeed();
                        }}
                        type="danger"
                      />
                    ) : <></>
                  }
                </div>
              </div>
            ))}
          </div>
        )}
      </div>

      {showDeleteModal && (
        <div className="fishery-modal-overlay" onClick={cancelDelete}>
          <div className="fishery-modal" onClick={e => e.stopPropagation()}>
            <div className="fishery-modal-header">
              <h2>Hapus pakan</h2>
              <button className="fishery-modal-close" onClick={cancelDelete}>&times;</button>
            </div>
            <p className="fishery-modal-text">Apakah kamu ingin menghapus pakan ini?</p>
            {deleteError && <p className="fishery-error">{deleteError}</p>}
            <div className="fishery-form-actions">
              <button type="button" className="fishery-btn-secondary" onClick={cancelDelete} disabled={deleting}>
                Batal
              </button>
              <button type="button" className="fishery-add-btn fishery-btn-danger" onClick={confirmDelete} disabled={deleting}>
                {deleting ? 'Menghapus...' : 'Hapus'}
              </button>
            </div>
          </div>
        </div>
      )}
    </>
  );
}
