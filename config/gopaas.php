<?php

function appConfig(): array
{
    static $cfg;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/app.php';
    }
    return $cfg;
}

function gopaasBaseUrl(): string
{
    return rtrim(appConfig()['gopaasBaseUrl'], '/');
}

function gopaasClearSessionAuth(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    unset($_SESSION['gopaas_token'], $_SESSION['gopaas_cookies']);
}

function gopaasCurl(string $method, string $url, string $token, ?string $body = null, array $extraHeaders = []): array
{
    $headers = array_merge([
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Bearer ' . $token,
    ], $extraHeaders);

    if (!empty($_SESSION['gopaas_cookies'])) {
        $headers[] = 'Cookie: ' . $_SESSION['gopaas_cookies'];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error    = curl_error($ch);
    curl_close($ch);

    if ($error) {
        throw new RuntimeException('Erreur réseau GoPaaS : ' . $error);
    }

    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : ['raw' => $response], $response];
}

function gopaasAuthenticate(string $login, string $password): string
{
    $last = null;
    foreach (['POST', 'GET'] as $method) {
        try {
            return gopaasAuthenticateRequest($login, $password, $method);
        } catch (RuntimeException $e) {
            $last = $e;
        }
    }
    throw $last ?? new RuntimeException('Authentification GoPaaS impossible');
}

function gopaasAuthenticateRequest(string $login, string $password, string $method): string
{
    $url         = gopaasBaseUrl() . '/api/authenticate/';
    $credentials = base64_encode($login . ':' . $password);

    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Basic ' . $credentials,
            'Accept: application/json',
        ],
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST]       = true;
        $opts[CURLOPT_POSTFIELDS] = '';
    } else {
        $opts[CURLOPT_HTTPGET] = true;
    }
    curl_setopt_array($ch, $opts);

    $response   = curl_exec($ch);
    $httpCode   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $error      = curl_error($ch);
    curl_close($ch);

    if ($error) {
        throw new RuntimeException('Impossible de joindre GoPaaS : ' . $error);
    }

    $headerBlock = is_string($response) ? substr($response, 0, $headerSize) : '';
    $body        = is_string($response) ? substr($response, $headerSize) : '';

    gopaasStoreAuthCookies($headerBlock);

    if ($httpCode === 401 || $httpCode === 403) {
        throw new RuntimeException('Identifiant ou mot de passe incorrect');
    }
    if ($httpCode !== 200 || $body === '') {
        throw new RuntimeException('Erreur GoPaaS (' . $httpCode . ')');
    }

    $data  = json_decode($body, true);
    $token = $data['token'] ?? null;
    if (!$token) {
        throw new RuntimeException('Token GoPaaS absent dans la réponse');
    }

    return $token;
}

function gopaasStoreAuthCookies(string $headerBlock): void
{
    if (session_status() !== PHP_SESSION_ACTIVE || $headerBlock === '') {
        return;
    }
    $cookies = [];
    foreach (preg_split('/\r\n|\n/', $headerBlock) as $line) {
        if (stripos($line, 'Set-Cookie:') !== 0) {
            continue;
        }
        $part = trim(substr($line, 11));
        $pair = explode(';', $part)[0] ?? '';
        if ($pair !== '') {
            $cookies[] = $pair;
        }
    }
    if ($cookies) {
        $_SESSION['gopaas_cookies'] = implode('; ', array_unique($cookies));
    }
}

function gopaasGetItem(string $table, string $cle, string $token, array $params = []): array
{
    $url = gopaasBaseUrl() . '/api/item/' . rawurlencode($table) . '/' . rawurlencode($cle) . '/';
    if ($params) {
        $url .= '?' . http_build_query($params);
    }

    [$code, $decoded, $raw] = gopaasCurl('GET', $url, $token);
    if ($code >= 400) {
        throw new RuntimeException(gopaasErrorMessage($decoded, $code, $raw), $code);
    }

    return gopaasNormalizeItem($decoded);
}

function gopaasErrorMessage(array $decoded, int $code, string $raw = ''): string
{
    if ($code === 401) {
        return 'Session GoPaaS expirée. Reconnectez-vous.';
    }
    if (!empty($decoded['message']) && is_string($decoded['message'])) {
        return $decoded['message'];
    }
    if (!empty($decoded['msg']) && is_string($decoded['msg'])) {
        return $decoded['msg'];
    }
    if (!empty($decoded['error'])) {
        return is_string($decoded['error']) ? $decoded['error'] : json_encode($decoded['error'], JSON_UNESCAPED_UNICODE);
    }
    if (!empty($decoded['raw']) && is_string($decoded['raw']) && strlen($decoded['raw']) < 400) {
        return "Erreur HTTP $code — " . $decoded['raw'];
    }
    if ($raw !== '' && str_starts_with(trim($raw), '<!DOCTYPE')) {
        return "Erreur HTTP $code — ressource GoPaaS introuvable";
    }
    if ($raw !== '' && strlen($raw) < 400) {
        return "Erreur HTTP $code — $raw";
    }
    return "Erreur HTTP $code";
}

function gopaasIsMatchSqlError(string $message): bool
{
    return str_contains($message, "near 'match")
        || str_contains($message, 'near `match')
        || (str_contains($message, '1064') && str_contains($message, 'match'))
        || str_contains($message, 'mot réservé MariaDB');
}

function gopaasGetMatchRows(string $token, array $params = []): array
{
    $cfg = appConfig();
    $q   = trim((string) ($params['textSearch'] ?? ''));
    $last = null;

    foreach ($cfg['webserviceListViews']['match'] ?? [] as $ws) {
        $tbl  = $ws['table'] ?? '';
        $view = $ws['view'] ?? '';
        if ($tbl === '' || $view === '') {
            continue;
        }
        try {
            $result = gopaasGetWebserviceList($tbl, $view, $token, $params);
            if (!empty($result['rows'])) {
                return $result;
            }
        } catch (RuntimeException $e) {
            $last = $e;
            gopaasThrowIfUnauthorized($e);
        }
    }

    foreach (gopaasModuleListViewIds('match') as $viewId) {
        try {
            return gopaasGetList($viewId, $token, $params);
        } catch (RuntimeException $e) {
            $last = $e;
            gopaasThrowIfUnauthorized($e);
        }
    }

    if ($last && gopaasIsMatchSqlError($last->getMessage())) {
        throw new RuntimeException('MATCH_SQL_VIEW', 500);
    }

    throw $last ?? new RuntimeException('Impossible de charger les matchs.');
}

function gopaasFriendlyError(string $message, string $module = ''): string
{
    if ($message === 'MATCH_SQL_VIEW' || gopaasIsMatchSqlError($message)) {
        return 'MATCH_SQL_VIEW';
    }
    if (str_contains($message, 'Session GoPaaS expirée')) {
        return $message;
    }
    if (strlen($message) > 320) {
        if (preg_match('/message["\']?\s*:\s*([^"\'\n]+)/i', $message, $m)) {
            return trim($m[1]);
        }
        return mb_substr($message, 0, 320) . '…';
    }
    return $message;
}

function gopaasJoueurCategoryList(): array
{
    $cfg = appConfig();
    return $cfg['joueurCategories'] ?? [];
}

function gopaasNormalizeCategory(string $value): string
{
    $value = mb_strtolower(trim($value));
    $value = str_replace([' ', '-', '_'], '', $value);
    if (in_array($value, ['senior', 'seniors', 'sénior', 'séniors'], true)) {
        return 'senior';
    }
    return $value;
}

function gopaasFilterJoueurRows(array $rows, string $cat): array
{
    if ($cat === '') {
        return $rows;
    }
    $catNorm = gopaasNormalizeCategory($cat);
    return array_values(array_filter($rows, static function (array $row) use ($catNorm): bool {
        $value = gopaasNormalizeCategory(gopaasLabel($row, 'categorie', gopaasLabel($row, 'catégorie')));
        return $value === $catNorm || str_contains($value, $catNorm);
    }));
}

function gopaasModuleListViewIds(string $module): array
{
    $cfg = appConfig();
    $ids = [];
    if (!empty($cfg['listViews'][$module])) {
        $ids[] = (string) $cfg['listViews'][$module];
    }
    $fallback = $cfg['listViewsFallback'][$module] ?? null;
    if (is_array($fallback)) {
        foreach ($fallback as $id) {
            $ids[] = (string) $id;
        }
    } elseif ($fallback) {
        $ids[] = (string) $fallback;
    }
    return array_values(array_unique(array_filter($ids)));
}

function gopaasThrowIfUnauthorized(RuntimeException $e): void
{
    if ($e->getCode() === 401) {
        gopaasClearSessionAuth();
        throw new RuntimeException('Session GoPaaS expirée. Reconnectez-vous.', 401);
    }
}

function gopaasBestListError(array $listErrors, string $module, array $viewIds): RuntimeException
{
    foreach ($listErrors as $e) {
        if ($e->getCode() >= 500) {
            return $e;
        }
    }
    if ($viewIds) {
        return new RuntimeException(
            'Impossible de charger la liste « ' . $module . ' » (vue(s) ' . implode(', ', $viewIds) . '). Vérifiez l\'ID de vue liste dans GoPaaS Studio.',
            $listErrors[0]->getCode() ?? 404
        );
    }
    return $listErrors[0] ?? new RuntimeException('Impossible de charger la liste « ' . $module . ' ».');
}

function gopaasGetWebserviceList(string $table, string $viewName, string $token, array $params = []): array
{
    $attempts = [
        [
            'tableName'    => $table,
            'viewName'     => $viewName,
            'filter_value' => $params['filter_value'] ?? '',
        ],
        [
            'tableName'    => $table,
            'idview'       => $viewName,
            'filter_value' => $params['filter_value'] ?? '',
        ],
    ];

    $last = null;
    foreach ($attempts as $query) {
        $url = gopaasBaseUrl() . '/webservice/view/list-item.php?' . http_build_query($query);
        [$code, $decoded, $raw] = gopaasCurl('GET', $url, $token);
        if ($code >= 400) {
            $last = new RuntimeException(gopaasErrorMessage($decoded, $code, $raw), $code);
            continue;
        }
        $rows = gopaasListRows($decoded);
        if ($rows || $code < 400) {
            return [
                'rows'   => $rows,
                'total'  => $decoded['total'] ?? count($rows),
                'raw'    => $decoded,
                'source' => 'webservice-list',
            ];
        }
    }

    throw $last ?? new RuntimeException('Webservice liste introuvable pour « ' . $table . ' ».');
}

function gopaasGetTableItems(string $table, string $token, array $params = []): array
{
    $url = gopaasBaseUrl() . '/api/item/' . rawurlencode($table) . '/';
    $skip = ['advancedSearch', 'textSearch', 'onlyVisible', 'columns', 'page', 'rowPerPage', 'filter_value'];
    $queryParams = array_diff_key($params, array_flip($skip));
    if ($queryParams) {
        $url .= '?' . http_build_query($queryParams);
    }

    [$code, $decoded, $raw] = gopaasCurl('GET', $url, $token);
    if ($code >= 400) {
        throw new RuntimeException(gopaasErrorMessage($decoded, $code, $raw), $code);
    }

    $rows = gopaasListRows($decoded);
    return [
        'rows'   => $rows,
        'total'  => count($rows),
        'raw'    => $decoded,
        'source' => 'item-table',
    ];
}

function gopaasFilterRows(array $rows, string $q): array
{
    if ($q === '') {
        return $rows;
    }
    $q = mb_strtolower($q);
    return array_values(array_filter($rows, static function (array $row) use ($q): bool {
        foreach ($row as $value) {
            if (is_scalar($value) && mb_stripos((string) $value, $q) !== false) {
                return true;
            }
        }
        return false;
    }));
}

function gopaasGetModuleRows(string $module, string $token, array $params = []): array
{
    $cfg               = appConfig();
    $table             = $cfg['tables'][$module] ?? null;
    $q                 = trim((string) ($params['textSearch'] ?? ''));
    $skipTableFallback = in_array($module, $cfg['skipTableFallback'] ?? [], true);
    $viewIds           = gopaasModuleListViewIds($module);
    $listErrors        = [];
    $last              = null;

    foreach ($viewIds as $viewId) {
        try {
            return gopaasGetList($viewId, $token, $params);
        } catch (RuntimeException $e) {
            $listErrors[] = $e;
            $last         = $e;
            gopaasThrowIfUnauthorized($e);
        }
    }

    foreach ($cfg['webserviceListViews'][$module] ?? [] as $ws) {
        $tbl  = $ws['table'] ?? $table;
        $view = $ws['view'] ?? '';
        if (!$tbl || $view === '') {
            continue;
        }
        try {
            $result = gopaasGetWebserviceList($tbl, $view, $token, $params);
            if ($q !== '') {
                $result['rows']  = gopaasFilterRows($result['rows'], $q);
                $result['total'] = count($result['rows']);
            }
            return $result;
        } catch (RuntimeException $e) {
            $last = $e;
            gopaasThrowIfUnauthorized($e);
        }
    }

    if ($skipTableFallback) {
        if ($listErrors) {
            throw gopaasBestListError($listErrors, $module, $viewIds);
        }
        throw $last ?? new RuntimeException('Impossible de charger la liste « ' . $module . ' ».');
    }

    $tables = array_values(array_unique(array_filter(array_merge(
        $cfg['tableAliases'][$module] ?? [],
        $table ? [$table] : []
    ))));
    foreach ($tables as $tbl) {
        try {
            $result = gopaasGetTableItems($tbl, $token, $params);
            if ($q !== '') {
                $result['rows']  = gopaasFilterRows($result['rows'], $q);
                $result['total'] = count($result['rows']);
            }
            return $result;
        } catch (RuntimeException $e) {
            $last = $e;
            gopaasThrowIfUnauthorized($e);
        }
    }

    if ($listErrors) {
        throw gopaasBestListError($listErrors, $module, $viewIds);
    }

    if (!$viewIds && !$tables) {
        throw new RuntimeException('Aucune vue liste configurée pour « ' . $module . ' ».');
    }

    throw $last ?? new RuntimeException('Impossible de charger la liste « ' . $module . ' ».');
}

/**
 * Vue liée sur fiche parent → GET /api/items/{tableName}/ + idview + filter_value.
 */
function gopaasGetItemsView(string $tableName, string $viewId, string $token, array $params = []): array
{
    $url = gopaasBaseUrl() . '/api/items/' . rawurlencode($tableName) . '/';

    $headerKeys   = ['advancedSearch', 'textSearch', 'onlyVisible', 'columns', 'page', 'rowPerPage', 'filter_value', 'idview', 'viewId'];
    $extraHeaders = [];
    $queryParams  = [];
    $hasViewHeader = false;

    foreach ($params as $key => $value) {
        if ($value === null || $value === '') {
            continue;
        }
        if (in_array($key, $headerKeys, true)) {
            $extraHeaders[] = $key . ': ' . $value;
            if ($key === 'idview' || $key === 'viewId') {
                $hasViewHeader = true;
            }
        } else {
            $queryParams[$key] = $value;
        }
    }
    if (!$hasViewHeader) {
        $extraHeaders[] = 'idview: ' . $viewId;
    }

    if ($queryParams) {
        $url .= '?' . http_build_query($queryParams);
    }

    [$code, $decoded, $raw] = gopaasCurl('GET', $url, $token, null, $extraHeaders);
    if ($code >= 400) {
        throw new RuntimeException(gopaasErrorMessage($decoded, $code, $raw), $code);
    }

    $rows = gopaasListRows($decoded);
    return [
        'rows'   => $rows,
        'total'  => $decoded['total'] ?? count($rows),
        'raw'    => $decoded,
        'source' => 'items-view',
    ];
}

function gopaasGetLinkedRows(string $parentModule, string $parentCle, string $token, array $params = []): array
{
    $cfg    = appConfig();
    $viewId = $cfg['linkedViews'][$parentModule] ?? null;
    $table  = $cfg['linkedItemTables'][$parentModule]
        ?? $cfg['tables'][$parentModule]
        ?? $parentModule;
    if (!$viewId || !$table || $parentCle === '') {
        return ['rows' => [], 'total' => 0];
    }

    $filterFields = $cfg['linkedFilters'][$parentModule] ?? [];
    $attempts = [
        array_merge($params, ['filter_value' => $parentCle]),
    ];
    foreach ($filterFields as $field) {
        $attempts[] = array_merge($params, ['advancedSearch' => $field . '|equal|' . $parentCle . '|']);
        $attempts[] = array_merge($params, ['advancedSearch' => $field . '|contain|' . $parentCle . '|']);
    }

    $last = null;
    foreach ($attempts as $attempt) {
        try {
            $result = gopaasGetItemsView((string) $table, (string) $viewId, $token, $attempt);
            if (!empty($result['rows'])) {
                return $result;
            }
        } catch (RuntimeException $e) {
            $last = $e;
            gopaasThrowIfUnauthorized($e);
        }
    }

    if ($last) {
        throw $last;
    }

    return ['rows' => [], 'total' => 0];
}

function gopaasLooksLikeCle(string $value): bool
{
    if ($value === '') {
        return false;
    }
    if (preg_match('/^(joueur|compte|observation|bilan|match|poste)\.\d{8}\.\d{6}\./', $value)) {
        return true;
    }
    if (preg_match('/^[a-f0-9]{24,}$/i', $value)) {
        return true;
    }
    return strlen($value) > 28 && str_contains($value, '.') && preg_match('/^[\w.]+$/', $value);
}

function gopaasConnectionLabel(array $row, string $field): string
{
    $connections = $row['connections'] ?? [];
    if (!isset($connections[$field]) || !is_array($connections[$field])) {
        return '';
    }
    $c = $connections[$field];
    if (!empty($c['nom']) && is_scalar($c['nom'])) {
        $nom = (string) $c['nom'];
        if (!empty($c['prenom']) && is_scalar($c['prenom'])) {
            return trim((string) $c['prenom'] . ' ' . $nom);
        }
        return $nom;
    }
    foreach (['label', 'complement', 'name', 'libelle'] as $key) {
        if (!empty($c[$key]) && is_scalar($c[$key]) && !gopaasLooksLikeCle((string) $c[$key])) {
            return (string) $c[$key];
        }
    }
    return '';
}

function gopaasLabel(array $row, string $field, string $fallback = ''): string
{
    $connectionFields = [$field];
    if ($field === 'club') {
        $connectionFields[] = 'compte';
    }
    if ($field === 'joueur') {
        $connectionFields[] = 'joueur';
    }
    foreach ($connectionFields as $connField) {
        $conn = gopaasConnectionLabel($row, $connField);
        if ($conn !== '') {
            return $conn;
        }
    }

    foreach (['_nom', '_label', '_complement', '_libelle', '_name'] as $suffix) {
        $v = gopaasField($row, $field . $suffix);
        if ($v !== '' && !gopaasLooksLikeCle($v)) {
            return $v;
        }
    }

    if ($field === 'joueur') {
        $prenom = gopaasField($row, 'joueur_prenom', gopaasField($row, 'prenom_joueur'));
        $nom    = gopaasField($row, 'joueur_nom', gopaasField($row, 'nom_joueur'));
        $full   = trim($prenom . ' ' . $nom);
        if ($full !== '') {
            return $full;
        }
    }

    $val = gopaasField($row, $field);
    if ($val !== '' && !gopaasLooksLikeCle($val)) {
        return $val;
    }

    return $fallback;
}

function gopaasRecordIdCandidates(string $module): array
{
    $cfg = appConfig();
    $pk  = $cfg['primaryKeys'][$module] ?? 'cle';

    return array_values(array_unique(array_filter([
        $pk,
        'cle',
        'id' . $module,
        'id',
    ])));
}

function gopaasRecordId(array $row, string $module): string
{
    foreach (gopaasRecordIdCandidates($module) as $field) {
        $val = $row[$field] ?? null;
        if (is_array($val)) {
            $val = $val['cle'] ?? $val['id'] ?? null;
        }
        if ($val !== null && $val !== '') {
            return (string) $val;
        }
    }
    return '';
}

function gopaasDetailUrl(string $page, string $module, array $row): string
{
    $id = gopaasRecordId($row, $module);
    return $id !== '' ? ($page . '?id=' . rawurlencode($id)) : '#';
}

function gopaasRequestId(): string
{
    return trim((string) ($_GET['id'] ?? $_GET['cle'] ?? ''));
}

/**
 * Doc GoPaaS : GET /api/item/{tableName}/{id}/ — id = identifiant unique de la fiche (cle ou id).
 */
function gopaasGetModuleItem(string $module, string $id, string $token): array
{
    $cfg   = appConfig();
    $table = $cfg['tables'][$module] ?? null;

    if (!$table || $id === '') {
        throw new RuntimeException('Fiche introuvable.');
    }

    $candidates = [$id];
    $listRow    = null;
    $last       = null;

    try {
        $list = gopaasGetModuleRows($module, $token, ['rowPerPage' => 250]);
        foreach ($list['rows'] as $row) {
            $rowIds = [];
            foreach (gopaasRecordIdCandidates($module) as $field) {
                $v = gopaasField($row, $field);
                if ($v !== '') {
                    $rowIds[] = $v;
                }
            }
            if (!in_array($id, $rowIds, true)) {
                continue;
            }
            $listRow    = $row;
            $candidates = array_merge($candidates, $rowIds);
            break;
        }
    } catch (RuntimeException) {
    }

    foreach (array_unique(array_filter($candidates)) as $tryId) {
        try {
            return gopaasGetItem($table, $tryId, $token);
        } catch (RuntimeException $e) {
            $last = $e;
        }
    }

    if (is_array($listRow)) {
        return $listRow;
    }

    throw $last ?? new RuntimeException('Fiche introuvable.');
}

function gopaasGetList(string $viewId, string $token, array $params = []): array
{
    $url = gopaasBaseUrl() . '/api/list/' . rawurlencode($viewId) . '/';

    $headerKeys   = ['advancedSearch', 'textSearch', 'onlyVisible', 'columns', 'page', 'rowPerPage', 'filter_value'];
    $extraHeaders = [];
    $queryParams  = [];

    foreach ($params as $key => $value) {
        if (in_array($key, $headerKeys, true)) {
            $extraHeaders[] = $key . ': ' . $value;
        } else {
            $queryParams[$key] = $value;
        }
    }
    if ($queryParams) {
        $url .= '?' . http_build_query($queryParams);
    }

    [$code, $decoded, $raw] = gopaasCurl('GET', $url, $token, null, $extraHeaders);
    if ($code >= 400) {
        throw new RuntimeException(gopaasErrorMessage($decoded, $code, $raw), $code);
    }

    $rows = gopaasListRows($decoded);
    return [
        'rows'   => $rows,
        'total'  => $decoded['total'] ?? count($rows),
        'raw'    => $decoded,
        'source' => 'list-view',
    ];
}

function gopaasListRows(array $decoded): array
{
    if (isset($decoded['rows']) && is_array($decoded['rows'])) {
        return array_map('gopaasRowData', $decoded['rows']);
    }
    if (isset($decoded['data']) && is_array($decoded['data'])) {
        return array_map('gopaasRowData', $decoded['data']);
    }
    if (isset($decoded[0]) && is_array($decoded[0])) {
        return array_map('gopaasRowData', $decoded);
    }
    return [];
}

function gopaasRowData(array $row): array
{
    if (isset($row['data']) && is_array($row['data'])) {
        return array_merge($row, $row['data']);
    }
    return $row;
}

function gopaasNormalizeItem(array $decoded): array
{
    if (isset($decoded[0]) && is_array($decoded[0]) && !isset($decoded['rows'], $decoded['data'])) {
        $decoded = $decoded[0];
    }
    if (isset($decoded['data']) && is_array($decoded['data']) && !isset($decoded['data'][0])) {
        $decoded = array_merge($decoded, $decoded['data']);
    } elseif (isset($decoded['data'][0]) && is_array($decoded['data'][0])) {
        $decoded = $decoded['data'][0];
    }
    if (isset($decoded['data']) && is_array($decoded['data'])) {
        $decoded = array_merge($decoded, $decoded['data']);
    }
    return gopaasRowData($decoded);
}

function gopaasField(array $row, string $field, string $fallback = ''): string
{
    $val = $row[$field] ?? $fallback;
    if (is_array($val)) {
        return (string) ($val['label'] ?? $val['nom'] ?? $val['cle'] ?? $val['value'] ?? $fallback);
    }
    return (string) ($val ?? $fallback);
}

function gopaasFieldBool(array $row, string $field): string
{
    $val = $row[$field] ?? null;
    if ($val === true || $val === 1 || $val === '1' || strtolower((string) $val) === 'oui' || strtolower((string) $val) === 'true') {
        return 'Oui';
    }
    if ($val === false || $val === 0 || $val === '0' || strtolower((string) $val) === 'non' || strtolower((string) $val) === 'false') {
        return 'Non';
    }
    return gopaasField($row, $field);
}

function gopaasFormatDate(string $value): string
{
    if ($value === '') {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date('d/m/Y', $ts) : $value;
}

function gopaasFileUrl(string $table, string $fileName): string
{
    $fileName = trim($fileName);
    if ($fileName === '') {
        return '';
    }
    if (str_starts_with($fileName, 'http://') || str_starts_with($fileName, 'https://') || str_starts_with($fileName, 'data:')) {
        return $fileName;
    }
    return gopaasBaseUrl() . '/webservice/file/download-file.php?tableName='
        . rawurlencode($table) . '&fileName=' . rawurlencode($fileName);
}

function buildBulletinContext(array $bilan, ?array $joueur = null): array
{
    $j = $joueur ?? [];
    $avatarName = urlencode(trim(gopaasField($j, 'prenom') . '+' . gopaasField($j, 'nom')));

    return [
        'prenom'             => gopaasField($j, 'prenom', gopaasField($bilan, 'prenom')),
        'nom'                => gopaasField($j, 'nom', gopaasField($bilan, 'nom')),
        'compte_nom'         => gopaasLabel($j, 'club', gopaasLabel($bilan, 'compte_nom', gopaasLabel($bilan, 'club'))),
        'Poste'              => gopaasLabel($j, 'poste', gopaasLabel($bilan, 'poste', gopaasLabel($bilan, 'Poste'))),
        'moyenne_generale'   => gopaasField($bilan, 'moyenne_generale', gopaasField($bilan, 'moyenne')),
        'tactique'           => gopaasField($bilan, 'tactique', gopaasField($bilan, 'appreciation_tactique')),
        'physique'           => gopaasField($bilan, 'physique', gopaasField($bilan, 'appreciation_physique')),
        'technique'          => gopaasField($bilan, 'technique', gopaasField($bilan, 'appreciation_technique')),
        'mental'             => gopaasField($bilan, 'mental', gopaasField($bilan, 'appreciation_mental')),
        'moyenne_technique'  => gopaasField($bilan, 'moyenne_technique'),
        'moyenne_physique'   => gopaasField($bilan, 'moyenne_physique'),
        'moyenne_mental'     => gopaasField($bilan, 'moyenne_mental'),
        'moyenne_tactique'   => gopaasField($bilan, 'moyenne_tactique'),
        'avatar_url'         => ($p = gopaasField($j, 'photo', gopaasField($j, 'avatar', ''))) !== ''
            ? gopaasFileUrl('joueur', $p)
            : 'avatar.png',
        'avatar_fallback'    => 'https://ui-avatars.com/api/?name=' . $avatarName . '&background=1a3a5c&color=ffffff&size=128',
    ];
}

function mergeBulletinTemplate(string $html, array $data): string
{
    $cfg        = appConfig();
    $htmlFields = $cfg['bulletinHtmlFields'] ?? [];

    return preg_replace_callback('/\[%([^%]+)%\]/', function (array $m) use ($data, $htmlFields) {
        $key = $m[1];
        $val = $data[$key] ?? '';

        if ($key === 'avatar' || $key === 'photo') {
            $val = $data['avatar_url'] ?? $val;
        }

        if (in_array($key, $htmlFields, true)) {
            return (string) $val;
        }

        return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
    }, $html);
}
