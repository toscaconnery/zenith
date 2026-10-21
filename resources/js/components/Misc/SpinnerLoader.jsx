export default function SpinnerLoader({text}) {
  return (
    <div className="loader-container">
      <div className="mr-2">
        <div className="spinner-loader"></div>
      </div>
      <p>{text}</p>
    </div>
  );
}