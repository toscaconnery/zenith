import { FileCheckCorner } from 'lucide-react';

export default function EndCycleBtn({
  cycleId
}) {

  const endThisCycle = async ({cycleId}) => {
    try {
      console.log('ending cycle:', cycleId)
      let path = `/api/v1/fishery/cycle/end/${cycleId}`

      const response = await fetch(path, {
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      });
      
      if (!response.ok) throw new Error('Failed to end cycle');
      
      window.location.replace('/fishery/cycle');

    } catch (error) {
      console.error('End cycle error:', error);
    }
  }

  return (
    <button className="fishery-danger-button mr-10" onClick={() => endThisCycle({cycleId})}>
      <FileCheckCorner size={15}/>
      Akhiri Siklus
    </button>
  );
}