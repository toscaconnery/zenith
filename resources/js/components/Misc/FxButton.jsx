export default function FxButton({label, action, icon}) {
  return (
    <div className="fishery-dx-button" onClick={action}>
      {icon ? <div>{icon}</div> : null}
      {label}
    </div>
  );
}