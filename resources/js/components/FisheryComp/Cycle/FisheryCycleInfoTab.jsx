import { useState, useEffect, useRef } from 'react';
import { Target, Fish, CalendarClock, Pencil, PaperBag, FileChartColumn } from 'lucide-react';
import { formatDateIDN, formatNumber } from '../../../utils/formatter';
import EndCycleBtn from './EndCycleBtn';
import CycleSummarySection from './CycleSummarySection';
import CycleDownloadModal from './CycleDownloadModal';
import FxButton from '../../Misc/FxButton';
import { getCycleDuration } from '../../../utils/time';

function useCountUp(target) {
  const [display, setDisplay] = useState(0);
  const currentRef = useRef(0);

  useEffect(() => {
    const from = currentRef.current;
    let start;
    let raf;

    const tick = (now) => {
      if (start === undefined) start = now;
      const t = Math.min((now - start) / 700, 1);
      const eased = t === 1 ? 1 : 1 - Math.pow(2, -10 * t);
      const value = t === 1 ? target : Math.round(from + (target - from) * eased);

      currentRef.current = value;
      setDisplay(value);
      if (t < 1) raf = requestAnimationFrame(tick);
    };

    raf = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(raf);
  }, [target]);

  return display;
}

function StatTile({ icon: Icon, tone, value, unit, label, action }) {
  const display = useCountUp(value ?? 0);

  return (
    <div className="cycle-stat-tile">
      <span className={`cycle-stat-tile__icon cycle-stat-tile__icon--${tone}`} aria-hidden="true">
        <Icon size={18} strokeWidth={2.2} />
      </span>
      <div className="cycle-stat-tile__meta">
        <span className="cycle-stat-tile__value">
          {value === null || value === undefined ? '-' : `${formatNumber(display)} ${unit}`}
        </span>
        <span className="cycle-stat-tile__label">{label}</span>
      </div>
      {action}
    </div>
  );
}

// The track is sized to whichever is larger, so usage past the target still fits
// inside the bar and the target stays readable as the split between the two fills.
function FeedProgress({ used, target }) {
  const [mounted, setMounted] = useState(false);
  const isOver = used > target;
  const denominator = isOver ? used : target;
  const fillWidth = denominator === 0 ? 0 : (Math.min(used, target) / denominator) * 100;
  const overWidth = isOver ? ((used - target) / used) * 100 : 0;
  const percent = target > 0 ? Math.round((used / target) * 100) : null;

  useEffect(() => {
    const raf = requestAnimationFrame(() => setMounted(true));
    return () => cancelAnimationFrame(raf);
  }, []);

  return (
    <div className="cycle-progress">
      <div className="cycle-progress__head">
        <span className="cycle-progress__title">Progres konsumsi pakan</span>
        <span className={`cycle-progress__percent${isOver ? ' cycle-progress__percent--over' : ''}`}>
          {percent === null ? '-' : `${formatNumber(percent)}%`}
        </span>
      </div>

      <div className="cycle-progress__track" role="img" aria-label={`${formatNumber(used)} Kg terpakai dari target ${formatNumber(target)} Kg`}>
        <span className="cycle-progress__fill" style={{ width: mounted ? `${fillWidth}%` : 0 }} />
        {isOver && <span className="cycle-progress__over" style={{ width: mounted ? `${overWidth}%` : 0 }} />}
        {isOver && <span className="cycle-progress__marker" style={{ left: `${(target / used) * 100}%` }} />}
      </div>

      <div className="cycle-progress__foot">
        <span>{formatNumber(used)} Kg terpakai</span>
        <span>{isOver ? `Kelebihan ${formatNumber(used-target)} Kg` : `Target ${formatNumber(target)} Kg`}</span>
      </div>
    </div>
  );
}

export default function FisheryCycleInfoTab({cycleId, cycle, pool, onDataLoaded, feed, feedWeight}) {
  const [loading, setLoading] = useState(!(cycle && pool));
  const [editingTarget, setEditingTarget] = useState(false);
  const [targetDraft, setTargetDraft] = useState('');
  const [savingTarget, setSavingTarget] = useState(false);
  const [showDownloadModal, setShowDownloadModal] = useState(false);

  useEffect(() => {
    // If we already have the data, no need to fetch again
    if (cycle && pool) {
      setLoading(false);
      return;
    }

    const loadData = async () => {
      try {
        // Fetch cycle data
        const cycleRes = await fetch(`/api/v1/fishery/cycle/${cycleId}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        });
        const cycleJson = await cycleRes.json();
        const fetchedCycle = cycleJson.data;

        const feedRes = await fetch(`/api/v1/fishery/cycle/feeds-used/${cycleId}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        })
        const feedJson = await feedRes.json();

        const totalFeedWeight = feedJson.data.reduce((sumWeight, item) => sumWeight + (item.volume * item.feed.weight), 0);

        // Pass both up to the parent so it can cache them
        onDataLoaded({
          cycle: fetchedCycle,
          pool: fetchedCycle.pool,
          feed: feedJson.data,
          feedWeight: totalFeedWeight,
        });
      } catch (error) {
        console.error(error);
      } finally {
        setLoading(false);
      }
    };

    loadData();
  }, [cycle, pool, cycleId, onDataLoaded]);

  if (loading) {
    return <p className="fishery-empty">Loading...</p>;
  }

  function countFeedType(feedData, type) {
    const sum = feedData
                  .filter((item) => (item?.feed?.type === type))
                  .reduce((sumWeight, item) => sumWeight + (item.volume * item.feed.weight), 0);
    return formatNumber(sum);
  }

  // const displayedFeedWeight = feedWeight;
  const sinkingFeedWeight = countFeedType(feed, 'sink');
  const floatingFeedWeight = countFeedType(feed, 'float');
  const cycleDuration = getCycleDuration(cycle);
  const feedTarget = cycle?.feed_target === null || cycle?.feed_target === undefined ? null : Number(cycle.feed_target);

  const startEditTarget = () => {
    setTargetDraft(feedTarget === null ? '' : String(feedTarget));
    setEditingTarget(true);
  };

  const saveFeedTarget = async () => {
    const value = targetDraft === '' ? null : Number(targetDraft);

    setSavingTarget(true);
    try {
      const res = await fetch(`/api/v1/fishery/cycle/feed-target/${cycleId}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Authorization: `Bearer ${localStorage.getItem('token')}`,
        },
        body: JSON.stringify({ feed_target: value }),
      });

      const json = await res.json();

      if (json.success) {
        onDataLoaded({ cycle: { ...cycle, feed_target: value }, pool, feed, feedWeight });
        setEditingTarget(false);
      }
    } catch (error) {
      console.error(error);
    } finally {
      setSavingTarget(false);
    }
  };

  return (
    <>
      {
        cycle ? (
          <>
            <div className="fishery-section-header">
              <div></div>
              <div>
                <FxButton
                  label={'Laporan'}
                  icon={<FileChartColumn size={15}/>}
                  action={() => setShowDownloadModal(true)}
                />
              </div>
            </div>

            <div className="cycle-stats">
              <StatTile icon={Fish} tone="green" value={Number(cycle.seed_count)} unit="ekor" label="Bibit ditebar" />

              <StatTile icon={CalendarClock} tone="cyan" value={cycleDuration.months} unit="bulan" label="Durasi" />

              <StatTile icon={PaperBag} tone="pink" value={Number(feedWeight)} unit="Kg" label="Pakan terpakai" />

              {
                editingTarget ? (
                  <div className="cycle-stat-tile cycle-stat-tile--editing">
                    <input
                      className="cycle-stat-tile__input"
                      type="number"
                      min={0}
                      step="0.1"
                      autoFocus
                      value={targetDraft}
                      onChange={e => setTargetDraft(e.target.value)}
                      aria-label="Target konsumsi pakan (kg)"
                    />
                    <div className="cycle-stat-tile__edit-actions">
                      <button type="button" className="cycle-stat-tile__btn" onClick={saveFeedTarget} disabled={savingTarget}>
                        {savingTarget ? 'Menyimpan...' : 'Simpan'}
                      </button>
                      <button type="button" className="cycle-stat-tile__btn cycle-stat-tile__btn--ghost" onClick={() => setEditingTarget(false)} disabled={savingTarget}>
                        Batal
                      </button>
                    </div>
                  </div>
                ) : (
                  <StatTile
                    icon={Target}
                    tone="violet"
                    value={feedTarget}
                    unit="Kg"
                    label="Target pakan"
                    action={
                      <button type="button" className="cycle-stat-tile__edit" onClick={startEditTarget} aria-label="Ubah target konsumsi pakan">
                        <Pencil size={13} strokeWidth={2.2} />
                      </button>
                    }
                  />
                )
              }

              
              {
                feedTarget !== null &&
                <FeedProgress used={Number(feedWeight) || 0} target={feedTarget} />
              }
            </div>

            <div className="fishery-detail-section">

              <h2 className="fishery-detail-section-title">Info Siklus</h2>
              <div className="fishery-info-card">
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Tanggal Masuk Bibit</span>
                  <span className="fishery-detail-value">{formatDateIDN(cycle.seed_date)}</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Biaya Bibit</span>
                  <span className="fishery-detail-value">Rp {Number(cycle.seed_price * cycle.seed_count).toLocaleString('id-ID')}</span>
                </div>
              </div>
            </div>

            <div className="fishery-detail-section">
              <h2 className="fishery-detail-section-title">Pakan</h2>
              <div className="fishery-info-card">
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Pakan tenggelam</span>
                  <span className="fishery-detail-value">{sinkingFeedWeight || '0'} Kg</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Pakan apung</span>
                  <span className="fishery-detail-value">{floatingFeedWeight || '0'} Kg</span>
                </div>
              </div>
            </div>

            <CycleSummarySection cycleId={cycleId} />

            {
              cycle?.status === 'ongoing' &&
              <div className="fishery-detail-section">
                <div className="fishery-section-header">
                  <div></div>
                  <div>
                    <EndCycleBtn cycleId={cycleId} />
                  </div>
                </div>
              </div>
            }

            <CycleDownloadModal
              open={showDownloadModal}
              cycleId={cycleId}
              cycle={cycle}
              onClose={() => setShowDownloadModal(false)}
            />

          </> 
        ) : (
          <></>
        )
      }
    </>
  );
}