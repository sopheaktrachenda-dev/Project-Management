<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in — TrackFlow</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="auth-shell">
        <div class="auth-card">
            <div class="flex items-center gap-3 mb-4">
                <span class="brand-mark" style="width:38px;height:38px;font-size:16px;">TF</span>
                <div>
                    <h1 style="margin:0;font-size:22px;letter-spacing:-0.02em;">TrackFlow</h1>
                    <p class="text-soft mb-0" style="font-size:13px;">Lightweight agile project management</p>
                </div>
            </div>

            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="pm@trackflow.test">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" id="password" type="password" name="password" required placeholder="••••••••">
                </div>

                <div class="form-group">
                    <label class="checkbox-row">
                        <input type="checkbox" name="remember" value="1">
                        <span>Keep me signed in</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;padding:10px;">Sign in</button>
            </form>

            <div class="demo-accounts">
                <div class="font-semibold mb-2">Demo logins (click to fill, password: <code>password</code>)</div>
                <button type="button" class="demo-account-btn" data-fill-login data-email="admin@trackflow.test" data-password="password">
                    <span><strong>Admin</strong> — Alice Admin</span>
                    <span class="font-mono text-soft">admin@trackflow.test</span>
                </button>
                <button type="button" class="demo-account-btn" data-fill-login data-email="pm@trackflow.test" data-password="password">
                    <span><strong>PM</strong> — Priya Manager</span>
                    <span class="font-mono text-soft">pm@trackflow.test</span>
                </button>
                <button type="button" class="demo-account-btn" data-fill-login data-email="po@trackflow.test" data-password="password">
                    <span><strong>PO</strong> — Omar Owner</span>
                    <span class="font-mono text-soft">po@trackflow.test</span>
                </button>
                <button type="button" class="demo-account-btn" data-fill-login data-email="dev@trackflow.test" data-password="password">
                    <span><strong>Dev</strong> — Devon Coder</span>
                    <span class="font-mono text-soft">dev@trackflow.test</span>
                </button>
                <button type="button" class="demo-account-btn" data-fill-login data-email="qa@trackflow.test" data-password="password">
                    <span><strong>QA</strong> — Quinn Tester</span>
                    <span class="font-mono text-soft">qa@trackflow.test</span>
                </button>
            </div>
        </div>
    </div>
    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
