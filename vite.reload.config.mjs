// Muat ulang otomatis saat pengembangan (tidak dipakai di server).
// Jalankan: npx vite --config vite.reload.config.mjs   (bersama: php artisan serve)
import fs from 'node:fs';
import path from 'node:path';

const penanda = path.resolve('public/muat-ulang');
const hapus = () => fs.rmSync(penanda, { force: true });

export default {
    publicDir: false,
    server: {
        host: '127.0.0.1',
        port: 5174,
        strictPort: true,
        watch: { ignored: ['**/vendor/**', '**/node_modules/**', '**/storage/**'] },
    },
    plugins: [{
        name: 'muat-ulang-laravel',
        configureServer(server) {
            server.httpServer.once('listening', () => fs.writeFileSync(penanda, 'http://127.0.0.1:5174'));
            server.httpServer.once('close', hapus);
            process.once('exit', hapus);
            ['SIGINT', 'SIGTERM'].forEach((s) => process.once(s, () => process.exit()));

            const dipantau = /[\\/](resources|routes|app|config|public[\\/](css|js))[\\/]/;
            server.watcher.on('all', (kejadian, berkas) => {
                if (dipantau.test(berkas)) server.ws.send({ type: 'full-reload', path: '*' });
            });
        },
    }],
};
