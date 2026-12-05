import { spawn } from 'node:child_process';

import { paths, port, prepareHost } from './host.mjs';

prepareHost();

const server = spawn('php', ['-S', `127.0.0.1:${port}`, `${paths.host}/server.php`], {
    cwd: `${paths.host}/public`,
    env: { ...process.env, PHP_CLI_SERVER_WORKERS: '4' },
    stdio: 'ignore',
});

for (const signal of ['SIGINT', 'SIGTERM']) {
    process.on(signal, () => {
        server.kill();
        process.exit(0);
    });
}

server.on('exit', (code) => process.exit(code ?? 0));
