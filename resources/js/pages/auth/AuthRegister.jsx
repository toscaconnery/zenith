import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { toast } from 'sonner';
import { ArrowLeft, User, Mail, Lock, Eye, EyeOff } from 'lucide-react';

export default function AuthRegister() {
  const navigate = useNavigate();
  const [form, setForm] = useState({
    name: '',
    email: '',
    password: '',
    showPassword: false,
  });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [nameError, setNameError] = useState('');
  const [emailError, setEmailError] = useState('');
  const [passwordError, setPasswordError] = useState('');

  const handleChange = (e) => {
    const { name, value } = e.target;
    setForm((prev) => ({ ...prev, [name]: value }));
    if (error) setError('');
    if (nameError) setNameError('');
    if (emailError) setEmailError('');
  };

  const handleShowPassword = () => {
    setForm((prev) => ({ ...prev, showPassword: !prev.showPassword }));
  };

  const handleEmailChange = (e) => {
    const email = e.target.value;
    setForm((prev) => ({ ...prev, email }));
    // Validate email format
    const emailRegex = /^[^\\s@]+@[^\\s@]+\\.[^\\s@]+$/;
    if (!emailRegex.test(email)) {
      setEmailError('Please enter a valid email address');
    } else {
      setEmailError('');
    }
  };

  const handlePasswordChange = (e) => {
    const password = e.target.value;
    setForm((prev) => ({ ...prev, password }));
    // Validate password length (min 8 characters)
    if (password.length < 8) {
      setPasswordError('Password must be at least 8 characters long');
    } else {
      setPasswordError('');
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    
    setLoading(true);
    setError('');
    setNameError('');
    setEmailError('');
    setPasswordError('');

    try {
      // Validate password length
      if (form.password.length < 8) {
        setPasswordError('Password must be at least 8 characters long');
        setLoading(false);
        return;
      }

      // Validate email format
      const emailRegex = /^[^@]+@[^@]+\.[^@]+$/;
      if (!emailRegex.test(form.email)) {
        setEmailError('Please enter a valid email address');
        setLoading(false);
        return;
      }

      const res = await fetch('/api/v1/auth/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form),
      });

      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        throw new Error(data.message || data.error || 'Registration failed');
      }
      // Store token for authenticated requests
      localStorage.setItem('token', data.token);
      // Notify navbar to update auth state
      window.dispatchEvent(new Event('authChanged'));
      // Show success message
      toast.success(data.message);
      // Redirect to home page
      navigate('/');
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
        Back to homepage
      </Link>

      <div className="auth-container">
        <div className="auth-card">
          <header className="auth-hero">
            <span className="auth-eyebrow">Patinvo</span>
            <h1>
              Create your <span className="gradient">account</span>
            </h1>
            <p>Create your account to get started.</p>
          </header>

          {error && (
            <div className="auth-error">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <circle cx="12" cy="12" r="10" />
                <line x1="15" y1="9" x2="9" y2="15" />
                <line x1="9" y1="9" x2="15" y2="15" />
              </svg>
              {error}
              <button
                type="button"
                onClick={() => {
                  setError('');
                  setForm({ name: '', email: '', password: '' });
                  setNameError('');
                  setEmailError('');
                  setPasswordError('');
                }}
                className="retry-button"
              >
                Try again
              </button>
            </div>
          )}

          <form className="auth-form" onSubmit={handleSubmit} noValidate>
            <div className="form-group">
              <label htmlFor="name">Name</label>
              <div className="auth-input">
                <User size={17} strokeWidth={2} aria-hidden="true" />
                <input
                  id="name"
                  type="text"
                  name="name"
                  value={form.name}
                  onChange={(e) => {
                    handleChange(e);
                    setForm((prev) => ({ ...prev, name: e.target.value }));
                  }}
                  placeholder="Your full name"
                  autoComplete="name"
                  required
                />
              </div>
              {nameError && <span className="input-error">{nameError}</span>}
            </div>

            <div className="form-group">
              <label htmlFor="email">Email</label>
              <div className="auth-input">
                <Mail size={17} strokeWidth={2} aria-hidden="true" />
                <input
                  id="email"
                  type="email"
                  name="email"
                  value={form.email}
                  onChange={handleEmailChange}
                  placeholder="you@example.com"
                  autoComplete="email"
                  required
                />
              </div>
              {emailError && <span className="input-error">{emailError}</span>}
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
                  onChange={handlePasswordChange}
                  placeholder="Enter your password"
                  autoComplete="new-password"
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
              {passwordError && <span className="input-error">{passwordError}</span>}
            </div>

            <button
              type="submit"
              className="btn-submit"
              disabled={loading}
            >
              {loading ? (
                <span className="btn-loading">
                  <span className="spinner" />
                  Signing up…
                </span>
              ) : (
                'Sign Up'
              )}
            </button>
          </form>

          <p className="auth-switch">
            Already have an account?{' '}
            <Link to="/fishery/login">Sign in</Link>
          </p>
        </div>
      </div>
    </div>
  );
}