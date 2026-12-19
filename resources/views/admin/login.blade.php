<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin sign in</title>
    @include('partials.design-head')
</head>
<body class="bg-surface-ivory font-body-md text-body-md text-on-surface antialiased min-h-screen flex items-center justify-center px-6">
    <div class="w-full max-w-md">
        <a href="/" class="flex items-center gap-3 justify-center mb-8">
            <span class="w-9 h-9 rounded-full bg-primary flex items-center justify-center"><span class="material-symbols-outlined text-on-primary text-[20px]">link</span></span>
            <span class="font-headline-sm text-headline-sm font-semibold tracking-tight text-text-primary">{{ \App\Models\Setting::get('site_name', 'Backylinks') }}</span>
        </a>
        <div class="bg-surface-clean border border-border-subtle shadow-sm p-8 md:p-10">
            <h1 class="font-headline-md text-headline-md text-text-primary mb-1">Admin sign in</h1>
            <p class="font-body-sm text-body-sm text-secondary mb-6">Use the admin account created by the database seeder.</p>
            <div id="error" class="hidden mb-4 p-3 bg-error-container text-on-error-container font-body-sm text-body-sm"></div>
            <form id="login" class="flex flex-col gap-4">
                <div>
                    <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="email">Email</label>
                    <input id="email" type="email" required autocomplete="username" class="w-full px-4 py-3 bg-surface-ivory border border-border-subtle focus:outline-none focus:border-text-primary">
                </div>
                <div>
                    <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="password">Password</label>
                    <input id="password" type="password" required autocomplete="current-password" class="w-full px-4 py-3 bg-surface-ivory border border-border-subtle focus:outline-none focus:border-text-primary">
                </div>
                <button id="submit" class="w-full mt-2 py-3.5 bg-text-primary text-surface-clean font-semibold hover:bg-primary transition-colors" type="submit">Sign in</button>
            </form>
        </div>
        <p class="text-center mt-6 font-body-sm text-body-sm text-secondary"><a href="/" class="hover:text-primary">← Back to website</a></p>
    </div>
    <script>
        if (localStorage.getItem('bl_token')) { location.replace('/admin'); }
        const form = document.getElementById('login'), err = document.getElementById('error'), btn = document.getElementById('submit');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            err.classList.add('hidden'); btn.disabled = true; btn.textContent = 'Signing in…';
            try {
                const res = await fetch('/api/admin/login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ email: document.getElementById('email').value, password: document.getElementById('password').value }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const msg = (data.errors && Object.values(data.errors)[0][0]) || data.message || 'Sign in failed.';
                    throw new Error(msg);
                }
                localStorage.setItem('bl_token', data.token);
                location.replace('/admin');
            } catch (ex) {
                err.textContent = ex.message; err.classList.remove('hidden');
                btn.disabled = false; btn.textContent = 'Sign in';
            }
        });
    </script>
</body>
</html>
