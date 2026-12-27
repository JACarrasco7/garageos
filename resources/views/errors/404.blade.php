<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#1F4FBF">
        <meta name="robots" content="noindex">
        <title>Página no encontrada · GarageOS</title>
        <script>
            (function (theme) {
                var dark = theme === 'dark' || (theme !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
            })((function () { try { return localStorage.getItem('theme'); } catch (e) { return null; } })());
        </script>
        <style>
            :root {
                color-scheme: light;
                --background: #F4F6FA;
                --foreground: #132036;
                --card: #FFFFFF;
                --muted-foreground: #4A5568;
                --primary: #1F4FBF;
                --primary-foreground: #FFFFFF;
                --border: #DCE2EC;
            }
            .dark {
                color-scheme: dark;
                --background: #0E131C;
                --foreground: #E8EDF5;
                --card: #171E2B;
                --muted-foreground: #A3AFC4;
                --primary: #86A8FF;
                --primary-foreground: #0B1220;
                --border: #263043;
            }
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1.5rem;
                background: var(--background);
                color: var(--foreground);
                font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
                -webkit-font-smoothing: antialiased;
            }
            main {
                width: 100%;
                max-width: 32rem;
                padding: 2.5rem 2rem;
                background: var(--card);
                border: 1px solid var(--border);
                border-radius: 1rem;
                text-align: center;
                box-shadow: 0 10px 30px rgb(19 32 54 / 8%);
            }
            .code {
                margin: 0;
                font-size: 3.5rem;
                font-weight: 700;
                line-height: 1;
                letter-spacing: -0.04em;
                color: var(--primary);
            }
            h1 { margin: 1rem 0 0; font-size: 1.5rem; font-weight: 700; }
            p { margin: 0.75rem 0 0; font-size: 1rem; line-height: 1.6; color: var(--muted-foreground); }
            a.button {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                margin-top: 1.75rem;
                padding: 0.625rem 1.25rem;
                border-radius: 0.5rem;
                background: var(--primary);
                color: var(--primary-foreground);
                font-size: 0.875rem;
                font-weight: 600;
                text-decoration: none;
            }
            a.button:hover { opacity: 0.9; }
            a.button:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        </style>
    </head>
    <body>
        <main>
            <p class="code">404</p>
            <h1>Página no encontrada</h1>
            <p>La dirección que has abierto no existe o ha dejado de estar disponible.</p>
            <a class="button" href="{{ url('/') }}">Volver al inicio</a>
        </main>
    </body>
</html>
