export default function EmptyState({ illustration, title, description }) {
  return (
    <div className="flex flex-col items-center justify-center px-4 py-10 text-center">
      {illustration}
      <div className="mt-3 text-[13px] font-semibold tracking-wide text-slate-500">{title}</div>
      {description ? (
        <div className="mt-1 max-w-[300px] text-[11.5px] leading-relaxed text-slate-400">
          {description}
        </div>
      ) : null}
    </div>
  );
}
