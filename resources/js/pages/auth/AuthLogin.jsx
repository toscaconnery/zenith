import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { toast } from 'sonner';
import { ArrowLeft, Mail, Lock, Eye, EyeOff } from 'lucide-react';

export default function AuthLogin() {
  const navigate = useNavigate();
  const [form, setForm] = useState({
    email: '',
    password: '',
    showPassword: false,
  });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const handleChange = (e) => {
    const { name, value } = e.target;
    setForm((prev) => ({ ...prev, [name]: value }));
    if (error) setError('');
  };

  const handleShowPassword = () => {
    setForm((prev) => ({ ...prev, showPassword: !prev.showPassword }));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!form.email || !form.password) return;

    setLoading(true);
    setError('');

    try {
      const res = await fetch('/api/v1/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form),
      });

      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        throw new Error(data.message || data.error || 'Login failed');
      }
      // Store token for authenticated requests
      localStorage.setItem('token', data.token);
      // Notify navbar to update auth state
      window.dispatchEvent(new Event('authChanged'));
      // Show success message
      toast.success(data.message);
      // Redirect to fishery pool list
      navigate('/fishery/pool');
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="auth-page">
      <Link to="/" className="auth-back">
        <ArrowLeft size={15} strokeWidth={2.4} aria-hidden="true" />
        Back to home
      </Link>

      <div className="auth-container">
        <div className="auth-card">
          <header className="auth-hero">
            <span className="auth-eyebrow">Patinvo</span>
            <h1>
              Welcome <span className="gradient">back</span>
            </h1>
            <p>Sign in to your account to continue.</p>
          </header>

          {error && (
            <div className="auth-error">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <circle cx="12" cy="12" r="10" />
                <line x1="15" y1="9" x2="9" y2="15" />
                <line x1="9" y1="9" x2="15" y2="15" />
              </svg>
              {error}
            </div>
          )}

          <form className="auth-form" onSubmit={handleSubmit} noValidate>
            <div className="form-group">
              <label htmlFor="email">Email</label>
              <div className="auth-input">
                <Mail size={17} strokeWidth={2} aria-hidden="true" />
                <input
                  id="email"
                  type="email"
                  name="email"
                  value={form.email}
                  onChange={handleChange}
                  placeholder="you@example.com"
                  autoComplete="email"
                  required
                />
              </div>
            </div>

            <div className="form-group">
              <label htmlFor="password">Password</label>
              <div className="auth-input">
                <Lock size={17} strokeWidth={2} aria-hidden="true" />
                <input
                  id="password"
                  type={form.showPassword ? "text" : "password"}
                  name="password"
                  value={form.password}
                  onChange={handleChange}
                  placeholder="Enter your password"
                  autoComplete="current-password"
                  required
                  className="password-input"
                />
                <button
                  type="button"
                  onClick={handleShowPassword}
                  className="show-password-btn"
                  aria-label={form.showPassword ? "Hide password" : "Show password"}
                >
                  {form.showPassword ? (
                    <EyeOff size={17} strokeWidth={2} aria-hidden="true" />
                  ) : (
                    <Eye size={17} strokeWidth={2} aria-hidden="true" />
                  )}
                </button>
              </div>
            </div>

            <button
              type="submit"
              className="btn-submit"
              disabled={loading}
            >
              {loading ? (
                <span className="btn-loading">
                  <span className="spinner" />
                  Signing in…
                </span>
              ) : (
                'Sign In'
              )}
            </button>
          </form>

          <p className="auth-switch">
            <Link to="/forgot-password">Forgot your password?</Link>
          </p>

          <p className="auth-switch">
            Don't have an account?{' '}
            <Link to="/fishery/register">Create one</Link>
          </p>
        </div>
      </div>
    </div>
  );
}