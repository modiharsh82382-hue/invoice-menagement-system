<?php

namespace App\Database;

use Illuminate\Database\Connectors\PostgresConnector as BasePostgresConnector;

class PostgresConnector extends BasePostgresConnector
{
    /**
     * Build the DSN, including the Neon endpoint id when connecting to Neon.
     *
     * Older libpq builds (such as the one bundled with Vercel's PHP runtime)
     * cannot send TLS SNI, so Neon rejects those connections unless the
     * endpoint id (the first label of the host) is passed via `options`.
     */
    protected function getDsn(array $config)
    {
        $dsn = parent::getDsn($config);

        $endpoint = $this->neonEndpointId($config['host'] ?? null);

        if ($endpoint !== null) {
            $dsn .= ";options='endpoint={$endpoint}'";
        }

        return $dsn;
    }

    protected function neonEndpointId(?string $host): ?string
    {
        if ($host === null || ! str_ends_with($host, '.neon.tech')) {
            return null;
        }

        return strtok($host, '.');
    }
}
