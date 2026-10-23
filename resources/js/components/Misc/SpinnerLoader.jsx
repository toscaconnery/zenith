export default function SpinnerLoader({text}) {
  return (
    <div className="loader-container flex items-center h-10 justify-center">
      <div className="mr-2">
        <div className="spinner-loader"></div>
      </div>
      <div className="text-emerald-600 loader-text">{text}</div>
    </div>
  );
}