<section class="auth-container{{ request()->routeIs('signup') ? ' active' : '' }}"
    data-login-url="{{ route('login') }}" data-signup-url="{{ route('signup') }}">
    <svg class="auth-icon-definitions" aria-hidden="true" focusable="false">
        <symbol id="auth-user-icon" viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="4"></circle>
            <path d="M5 21a7 7 0 0 1 14 0"></path>
        </symbol>
        <symbol id="auth-lock-icon" viewBox="0 0 24 24">
            <rect x="4" y="10" width="16" height="11" rx="2"></rect>
            <path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3"></path>
        </symbol>
    </svg>
    <div class="auth-form-box auth-login-box">
        <form class="classic-auth-form" method="post" action="{{ route('login.store') }}">
            @csrf
            <h2>Log In</h2>
            <div class="classic-input-box">
                <label class="visually-hidden" for="login-username">Username</label>
                <span class="classic-input-icon" aria-hidden="true"><svg><use href="#auth-user-icon"></use></svg></span>
                <input id="login-username" name="username" type="text" value="{{ old('username') }}"
                    placeholder="Username" autocomplete="username" required>
            </div>
            <div class="classic-input-box">
                <label class="visually-hidden" for="login-password">Password</label>
                <span class="classic-input-icon" aria-hidden="true"><svg><use href="#auth-lock-icon"></use></svg></span>
                <input id="login-password" name="password" type="password" placeholder="Password"
                    autocomplete="current-password" required>
            </div>
            <button type="submit" class="classic-auth-button">Log In</button>
            <a class="forgot-password-link" href="{{ route('password.help') }}">Forgot Password?</a>
        </form>
    </div>

    <div class="auth-form-box auth-register-box">
        <form class="classic-auth-form" method="post" action="{{ route('signup.store') }}">
            @csrf
            <h2>Sign Up</h2>
            <div class="classic-input-box">
                <label class="visually-hidden" for="signup-username">Username</label>
                <span class="classic-input-icon" aria-hidden="true"><svg><use href="#auth-user-icon"></use></svg></span>
                <input id="signup-username" name="username" type="text" value="{{ old('username') }}"
                    placeholder="Username" minlength="3" maxlength="50" autocomplete="username" required>
            </div>
            <div class="classic-input-box">
                <label class="visually-hidden" for="signup-password">Password</label>
                <span class="classic-input-icon" aria-hidden="true"><svg><use href="#auth-lock-icon"></use></svg></span>
                <input id="signup-password" name="password" type="password" placeholder="Password"
                    minlength="6" autocomplete="new-password" required>
            </div>
            <div class="classic-input-box">
                <label class="visually-hidden" for="signup-password-confirmation">Confirm password</label>
                <span class="classic-input-icon" aria-hidden="true"><svg><use href="#auth-lock-icon"></use></svg></span>
                <input id="signup-password-confirmation" name="password_confirmation" type="password"
                    placeholder="Confirm Password" minlength="6" autocomplete="new-password" required>
            </div>
            <button type="submit" class="classic-auth-button">Create Account</button>
        </form>
    </div>

    <div class="classic-toggle-box">
        <div class="classic-toggle-panel classic-toggle-left">
            <h1>Hello, Friend!</h1>
            <a class="classic-panel-button signup-toggle" href="{{ route('signup') }}">Sign Up</a>
        </div>
        <div class="classic-toggle-panel classic-toggle-right">
            <h1>Welcome Back</h1>
            <a class="classic-panel-button login-toggle" href="{{ route('login') }}">Log In</a>
        </div>
    </div>
</section>
<script src="{{ asset('js/auth.js') }}" defer></script>
