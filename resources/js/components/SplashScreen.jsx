
import '../../css/legacy/splashscreen.css';

export default function SplashScreen() {
  return (
    <div className="fishery-splash">
      <div className="fishery-splash__content">
        <img
          className="fishery-splash__logo"
          src="/fishery-512.png"
          alt="Fishery"
          width="120"
          height="120"
        />

        <h1 className="fishery-splash__title">
          Fishery
        </h1>

        <p className="fishery-splash__tagline">
          Manage your fishery activities
        </p>

        <div
          className="fishery-splash__loader"
          role="status"
          aria-label="Loading Fishery"
        />

        <p className="fishery-splash__version">
          Version 1.0.5
        </p>
      </div>
    </div>
  );
}
