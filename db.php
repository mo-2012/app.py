<?php
/**
 * Supabase REST (PostgREST) client.
 * The app no longer opens a local MySQL/PDO connection — every query goes
 * over HTTPS to Supabase's auto-generated REST API using the service_role key,
 * which is safe here because these calls only ever run on the server.
 */

function sb_request(string $method, string $path, array $query = [], $body = null, array $extraHeaders = []): array {
    $url = rtrim(SUPABASE_URL, '/') . $path;
    if ($query) {
        $url .= '?' . http_build_query($query);
    }

    $headers = array_merge([
        'apikey: ' . SUPABASE_SERVICE_KEY,
        'Authorization: Bearer ' . SUPABASE_SERVICE_KEY,
        'Content-Type: application/json',
    ], $extraHeaders);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        error_log('Supabase request error: ' . $curlErr);
        return ['status' => 0, 'data' => null];
    }

    return ['status' => $status, 'data' => json_decode($raw, true)];
}

/** SELECT helper. $filters is ['column' => 'eq.value', ...] (PostgREST operator syntax). */
function sb_select(string $table, array $filters = [], string $select = '*', ?string $order = null, ?int $limit = null): array {
    $query = array_merge(['select' => $select], $filters);
    if ($order) $query['order'] = $order;
    if ($limit) $query['limit'] = $limit;
    $res = sb_request('GET', "/rest/v1/{$table}", $query);
    return is_array($res['data']) ? $res['data'] : [];
}

function sb_select_one(string $table, array $filters = [], string $select = '*'): ?array {
    $rows = sb_select($table, $filters, $select, null, 1);
    return $rows[0] ?? null;
}

function sb_insert(string $table, array $row): ?array {
    $res = sb_request('POST', "/rest/v1/{$table}", [], $row, ['Prefer: return=representation']);
    return $res['data'][0] ?? null;
}

function sb_update(string $table, array $filters, array $values): array {
    $res = sb_request('PATCH', "/rest/v1/{$table}", $filters, $values, ['Prefer: return=representation']);
    return is_array($res['data']) ? $res['data'] : [];
}

function sb_delete(string $table, array $filters): void {
    sb_request('DELETE', "/rest/v1/{$table}", $filters);
}
