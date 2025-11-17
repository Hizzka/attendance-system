<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Sign in - {{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600" rel="stylesheet" />

        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background-color: #f3f7f2;
                min-height: 100vh;
                display: flex;
            }

            .container {
                display: flex;
                width: 100%;
                min-height: 100vh;
            }

            /* Left side - Sign in form */
            .form-section {
                flex: 1;
                background-color: #f8f6f2;
                padding: 60px 80px;
                display: flex;
                flex-direction: column;
                justify-content: center;
                max-width: 600px;
                box-shadow: 0 0 24px 0 #dbe7dd33;
            }

            .back-button {
                color: #6b705c;
                text-decoration: none;
                font-size: 24px;
                margin-bottom: 30px;
                display: inline-block;
                width: fit-content;
            }

            h1 {
                font-size: 32px;
                font-weight: 600;
                color: #386641;
                margin-bottom: 40px;
            }

            .form-group {
                margin-bottom: 24px;
            }

            label {
                display: block;
                font-size: 14px;
                font-weight: 500;
                color: #6b705c;
                margin-bottom: 8px;
            }

            label .required {
                color: #ff0000;
                margin-left: 2px;
            }

            .form-group-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 8px;
            }

            .forgot-password {
                font-size: 13px;
                color: #a7c957;
                text-decoration: none;
            }

            .forgot-password:hover {
                color: #386641;
            }

            input[type="email"],
            input[type="password"] {
                width: 100%;
                padding: 12px 16px;
                border: 1px solid #b7b7a4;
                border-radius: 6px;
                font-size: 14px;
                transition: border-color 0.3s;
                background: #f3f7f2;
            }

            input[type="email"]:focus,
            input[type="password"]:focus {
                outline: none;
                border-color: #a7c957;
            }

            .password-wrapper {
                position: relative;
            }

            .toggle-password {
                position: absolute;
                right: 12px;
                top: 50%;
                transform: translateY(-50%);
                background: none;
                border: none;
                cursor: pointer;
                padding: 4px;
                color: #6b705c;
            }

            .sign-in-button {
                width: 100%;
                padding: 14px;
                background: linear-gradient(135deg, #a7c957 0%, #386641 100%);
                color: white;
                border: none;
                border-radius: 6px;
                font-size: 15px;
                font-weight: 600;
                cursor: pointer;
                margin-top: 10px;
                transition: opacity 0.3s;
            }

            .sign-in-button:hover {
                opacity: 0.9;
                background: linear-gradient(135deg, #6a994e 0%, #386641 100%);
            }

            .divider {
                text-align: center;
                margin: 30px 0;
                color: #6b705c;
                font-size: 14px;
                position: relative;
            }

            .divider::before,
            .divider::after {
                content: '';
                position: absolute;
                top: 50%;
                width: 45%;
                height: 1px;
                background-color: #b7b7a4;
            }

            .divider::before {
                left: 0;
            }

            .divider::after {
                right: 0;
            }

            .social-buttons {
                display: flex;
                flex-direction: column;
                gap: 12px;
            }

            .social-button {
                width: 100%;
                padding: 12px;
                border: 1px solid #b7b7a4;
                border-radius: 6px;
                background: #f3f7f2;
                font-size: 14px;
                font-weight: 500;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                transition: background-color 0.3s;
            }

            .social-button:hover {
                background-color: #e9edc9;
            }

            .social-button img {
                width: 20px;
                height: 20px;
            }

            .signup-link {
                text-align: center;
                margin-top: 30px;
                font-size: 14px;
                color: #6b705c;
            }

            .signup-link a {
                color: #a7c957;
                text-decoration: none;
                font-weight: 500;
            }

            .signup-link a:hover {
                text-decoration: underline;
                color: #386641;
            }

            /* Right side - Brand section */
            .brand-section {
                flex: 1;
                background: linear-gradient(135deg, #e9edc9 0%, #b7b7a4 100%);
                padding: 80px;
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                color: #386641;
                position: relative;
            }

            .logo {
                position: absolute;
                top: 60px;
                left: 80px;
                font-size: 32px;
                font-weight: 700;
                display: flex;
                align-items: center;
                gap: 8px;
                color: #6b705c;
            }

            .logo-icon {
                font-size: 40px;
                color: #a7c957;
            }

            .brand-content {
                max-width: 600px;
                text-align: center;
            }

            .brand-title {
                font-size: 56px;
                font-weight: 700;
                line-height: 1.2;
                margin-bottom: 30px;
                color: #386641;
            }

            .brand-title .highlight {
                color: #a7c957;
            }

            .brand-description {
                font-size: 20px;
                line-height: 1.6;
                margin-bottom: 30px;
                opacity: 0.95;
                color: #6b705c;
            }

            .brand-footer {
                font-size: 18px;
                opacity: 0.9;
                color: #6b705c;
            }

            .error-message {
                background-color: #fee;
                color: #c33;
                padding: 12px;
                border-radius: 6px;
                margin-bottom: 20px;
                font-size: 14px;
            }

            @media (max-width: 1024px) {
                .container {
                    flex-direction: column;
                }

                .brand-section {
                    display: none;
                }

                .form-section {
                    max-width: 100%;
                    padding: 40px 30px;
                }
            }
        </style>
    </head>
    <body>
        <div class="container">
            <!-- Left Side - Brand Section -->
            <div class="brand-section">
                <div class="logo">
                    <span class="logo-icon">⚡</span>
                    <span>make</span>
                </div>

                <div class="brand-content">
                    <h2 class="brand-title">
                        Bring ideas to life <span class="highlight">#withMake</span>
                    </h2>
                    <p class="brand-description">
                        From tasks and workflows to apps and systems, build and automate anything in one powerful visual platform.
                    </p>
                    <p class="brand-footer">
                        Trusted by 500 000+ Makers | Free forever
                    </p>
                </div>
            </div>

            <!-- Right Side - Sign In Form -->
            <div class="form-section">
                
                
                <h1>Sign in</h1>

                @if ($errors->any())
                    <div class="error-message">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="form-group">
                        <label for="email">
                            Email <span class="required">*</span>
                        </label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            value="{{ old('email') }}"
                            required 
                            autofocus
                        >
                    </div>

                    <div class="form-group">
                        <div class="form-group-header">
                            <label for="password">
                                Password <span class="required">*</span>
                            </label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="forgot-password">
                                    Forgot password?
                                </a>
                            @endif
                        </div>
                        <div class="password-wrapper">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                required
                            >
                            <button type="button" class="toggle-password" onclick="togglePassword()">
                                <svg id="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="sign-in-button">
                        Sign in
                    </button>
                </form>
            </div>
        </div>

        <script>
            function togglePassword() {
                const passwordInput = document.getElementById('password');
                const eyeIcon = document.getElementById('eye-icon');
                
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    eyeIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
                } else {
                    passwordInput.type = 'password';
                    eyeIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
                }
            }

            function toggleOtherOptions() {
                alert('Additional sign-in options will be shown here');
            }
        </script>
    </body>
</html>
