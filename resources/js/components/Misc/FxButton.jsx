export default function FxButton({label, action, icon, type='default', big=false}) {
  let buttonClass = "fishery-dx-button"
  if (type === "green") {
    buttonClass += " fishery-mng-btn"
  }
  if (type === "danger") {
    buttonClass += " fishery-danger-button"
  }
  if (big) {
    buttonClass += " btn-big-pad"
  }
  return (
    <div className={buttonClass} onClick={action}>
      {icon ? <div>{icon}</div> : null}
      {label}
    </div>
  );
}