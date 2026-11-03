export default function PeriodReportButton({label, action, icon, big=false}) {
  let buttonClass = "ml-0 fishery-dx-button fishery-mng-btn"
//   if (type === "green") {
//     buttonClass += " fishery-mng-btn"
//   }
//   if (type === "danger") {
//     buttonClass += " fishery-danger-button"
//   }
//   if (big) {
//     buttonClass += " btn-big-pad"
//   }
  return (
    <div className={buttonClass} onClick={action}>
      {icon ? <div>{icon}</div> : null}
      {label}
    </div>
  );
}