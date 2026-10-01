import { FileCheckCorner } from 'lucide-react';

export default function EndCycleBtn({
  cycleId
}) {

  const endThisCycle = async ({cycleId}) => {
    try {
      console.log('ending cycle:', cycleId)
      let path = `/api/v1/fishery/report/excel/${cycleId}`

      // const response = await fetch(path, {
      //   headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      // });
      
      // if (!response.ok) throw new Error('Failed to download');

      // // Convert response to blob
      // const blob = await response.blob();
      
      // // Create a temporary link element
      // const url = window.URL.createObjectURL(blob);
      // const a = document.createElement('a');
      // a.href = url;
      // a.download = `${label} ${cycle.label}.xlsx`;
      
      // // Append to body, click, and remove
      // document.body.appendChild(a);
      // a.click();
      // a.remove();
      
      // // Clean up the object URL
      // window.URL.revokeObjectURL(url);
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