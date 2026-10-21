import { FileCheckCorner } from 'lucide-react';
import FxButton from '../../Misc/FxButton';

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
    <FxButton
      label={"Akhiri Siklus"}
      action={() => endThisCycle({cycleId})}
      icon={<FileCheckCorner size={15}/>}
      type={"danger"}
    />
  );
}