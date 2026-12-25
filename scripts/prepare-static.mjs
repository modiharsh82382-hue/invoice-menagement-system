import { cpSync, existsSync, mkdirSync, rmSync } from 'node:fs'

// Vercel serves the output directory from its static network, while PHP runs
// in a serverless function. Copy only public assets there so the app source
// (including public/index.php) is never exposed as static files.
rmSync('static', { recursive: true, force: true })
mkdirSync('static', { recursive: true })

cpSync('public/build', 'static/build', { recursive: true })

for (const file of ['favicon.ico', 'robots.txt']) {
    if (existsSync(`public/${file}`)) {
        cpSync(`public/${file}`, `static/${file}`)
    }
}
