<?php

if (!defined('ABSPATH')) exit;

final class SGAP_GitHub {
    private const PATHS = [
        'repository' => '',
        'issues' => '/issues?state=open&per_page=15',
        'pull-requests' => '/pulls?state=open&per_page=15',
        'ci' => '/actions/runs?per_page=15',
    ];

    public static function definitions(): array {
        $definitions = [];
        foreach ([
            'repository' => ['GitHub-repository', 'Læs metadata for et tilladt repository.'],
            'issues' => ['GitHub-issues', 'Læs op til 15 åbne issues i et tilladt repository.'],
            'pull-requests' => ['GitHub-pull requests', 'Læs op til 15 åbne pull requests i et tilladt repository.'],
            'ci' => ['GitHub CI-status', 'Læs status for de seneste 15 GitHub Actions-kørsler i et tilladt repository.'],
        ] as $kind => [$label, $description]) {
            $definitions['github-' . $kind] = [$label, $description, [
                'repository' => ['type' => 'string', 'description' => 'Tilladt GitHub-repository i formatet ejer/navn.'],
            ], ['repository'], static fn($input) => self::read($kind, (string) ($input['repository'] ?? '')), true, true];
        }
        return $definitions;
    }

    public static function read(string $kind, string $repository) {
        if (!current_user_can('manage_options')) {
            return new WP_Error('sgap_github_permission', 'Adgang nægtet.');
        }
        $repository = strtolower(trim($repository));
        $allowed = preg_split('/[\s,]+/', strtolower(trim((string) SGAP_Settings::get('github_repositories'))), -1, PREG_SPLIT_NO_EMPTY);
        if (!isset(self::PATHS[$kind]) || !preg_match('~\A[a-z0-9][a-z0-9-]*/[a-z0-9_][a-z0-9_.-]*\z~D', $repository)
            || !in_array($repository, $allowed, true)) {
            return new WP_Error('sgap_github_repository', 'Repositoryet skal være tilladt under Settings → Keys → GitHub.');
        }
        $token = trim((string) SGAP_Settings::get('github_read_token'));
        if ($token === '' || preg_match('/\s/', $token)) {
            return new WP_Error('sgap_github_token', 'Gem en GitHub-læsenøgle under Settings → Keys.');
        }
        $response = wp_remote_get('https://api.github.com/repos/' . $repository . self::PATHS[$kind], [
            'timeout' => 8, 'redirection' => 0, 'limit_response_size' => 1048576,
            'headers' => ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/vnd.github+json',
                'X-GitHub-Api-Version' => '2022-11-28', 'User-Agent' => 'Steamgears Autopilot'],
        ]);
        if (is_wp_error($response)) {
            return new WP_Error('sgap_github_http', 'Forbindelsen til GitHub mislykkedes.');
        }
        $status = (int) wp_remote_retrieve_response_code($response);
        if ($status !== 200) {
            return new WP_Error('sgap_github_http', 'GitHub svarede med HTTP ' . $status . '. Kontrollér læseadgangen.');
        }
        $data = json_decode((string) wp_remote_retrieve_body($response), true);
        if (!is_array($data)) {
            return new WP_Error('sgap_github_response', 'GitHub returnerede et ugyldigt svar.');
        }
        if ($kind === 'repository') {
            return ['repository' => $repository, 'data' => self::select($data, ['full_name', 'description', 'default_branch', 'private', 'html_url', 'updated_at'])];
        }
        $rows = $kind === 'ci' ? ($data['workflow_runs'] ?? []) : $data;
        $fields = $kind === 'ci'
            ? ['id', 'name', 'head_branch', 'status', 'conclusion', 'html_url', 'updated_at']
            : ['number', 'title', 'state', 'draft', 'html_url', 'updated_at'];
        $items = [];
        foreach (array_slice((array) $rows, 0, 15) as $row) {
            if (is_array($row) && ($kind !== 'issues' || !isset($row['pull_request']))) {
                $items[] = self::select($row, $fields);
            }
        }
        return ['repository' => $repository, 'items' => $items];
    }

    private static function select(array $data, array $fields): array {
        $values = array_intersect_key($data, array_flip($fields));
        foreach ($values as $key => $value) {
            if (is_string($value)) {
                $values[$key] = mb_substr($value, 0, 400);
            }
        }
        return $values;
    }
}
