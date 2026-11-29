<?php
/**
 * Git for the AI Chat: the owner's checkout, read at will and written only with an explicit
 * confirm. Commands run with an argument array — never through a shell — in the WordPress
 * root (ABSPATH), so a commit message or a path from the model cannot become a second command.
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_Git {
    /** Longest output handed back to the model; git log on a big repo is otherwise a wall of text. */
    const MAX_OUTPUT = 12000;
    const MAX_MESSAGE = 200;
    const TIMEOUT = 60;
    const ACTIONS = ['status', 'log', 'diff', 'show', 'branch', 'commit', 'push'];

    public static function init(): void {
        add_action('wp_abilities_api_init', [__CLASS__, 'register']);
    }

    public static function register(): void {
        if (!function_exists('wp_register_ability')) {
            return;
        }
        wp_register_ability(SGAP_Abilities::CATEGORY . '/git', [
            'label' => 'Git',
            'description' => 'Git in the WordPress root: status, log, diff, show and branch read the checkout; commit and push change it and require confirm=true. Runs git directly, without a shell.',
            'category' => SGAP_Abilities::CATEGORY,
            'input_schema' => SGAP_Abilities::object([
                'action' => ['type' => 'string', 'enum' => self::ACTIONS],
                'path' => ['type' => 'string', 'description' => 'Optional path inside the repository, e.g. wp-content/plugins/steamgears-autopilot.'],
                'ref' => ['type' => 'string', 'description' => 'show only: commit, tag or branch. Default HEAD.'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 20, 'description' => 'log only: how many commits.'],
                'cached' => ['type' => 'boolean', 'default' => false, 'description' => 'diff only: staged changes instead of the working tree.'],
                'message' => ['type' => 'string', 'description' => 'commit only: the commit message.'],
                'all' => ['type' => 'boolean', 'default' => true, 'description' => 'commit only: include changes to tracked files (git commit -a).'],
                'remote' => ['type' => 'string', 'default' => 'origin', 'description' => 'push only.'],
                'branch' => ['type' => 'string', 'description' => 'push only: defaults to the current branch.'],
                'confirm' => ['type' => 'boolean', 'default' => false, 'description' => 'commit and push only: must be true.'],
            ], ['action']),
            'output_schema' => ['type' => 'object'],
            'execute_callback' => [__CLASS__, 'execute'],
            'permission_callback' => [SGAP_Abilities::class, 'can_manage'],
            'meta' => SGAP_Abilities::meta(false, false, false),
        ]);
    }

    /** Where git runs: the WordPress root, as chosen. No trailing slash. */
    public static function root(): string {
        return rtrim(str_replace('\\', '/', (string) ABSPATH), '/');
    }

    /** A checkout has a .git directory, or a .git file when it is a worktree. */
    public static function is_repo(): bool {
        $root = self::root();
        return $root !== '' && (is_dir($root . '/.git') || is_file($root . '/.git'));
    }

    /**
     * One plain commit, tag, branch or remote name. An empty answer means refused, so
     * something that starts with a dash can never be read as an option.
     */
    public static function safe_token(string $value): string {
        $value = trim($value);
        if ($value === '' || strlen($value) > 120 || $value[0] === '-') {
            return '';
        }
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._\/~^{}@-]*$/', $value) ? $value : '';
    }

    /** A path relative to the root, with no way out of it. Empty answer means refused. */
    public static function safe_path(string $value): string {
        $value = ltrim(str_replace('\\', '/', trim($value)), '/');
        if ($value === '' || $value[0] === '-' || str_contains('/' . $value . '/', '/../')) {
            return '';
        }
        return preg_match('/^[A-Za-z0-9 ._\/-]+$/', $value) ? $value : '';
    }

    /** A commit message on one line: git -m takes it as data, never as a command. */
    public static function message(string $message): string {
        $message = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $message));
        $max = self::MAX_MESSAGE;
        return function_exists('mb_substr') ? mb_substr($message, 0, $max) : substr($message, 0, $max);
    }

    /**
     * The git arguments for an input, without running anything — so a test can prove a
     * message stays one argument and an option cannot pose as a ref.
     * @return array{args: string[], label: string}|WP_Error
     */
    public static function command(array $input) {
        $action = (string) ($input['action'] ?? '');
        $path = trim((string) ($input['path'] ?? ''));
        if ($path !== '') {
            $path = self::safe_path($path);
            if ($path === '') {
                return new WP_Error('sgap_git_path', 'The path must be relative and stay inside the repository.');
            }
        }
        switch ($action) {
            case 'status':
                $args = ['status', '--porcelain=v1', '--branch'];
                break;
            case 'branch':
                $args = ['branch', '-vv', '--no-color'];
                break;
            case 'log':
                $limit = max(1, min(200, (int) ($input['limit'] ?? 20)));
                $args = ['log', '--oneline', '--decorate', '--no-color', '-n', (string) $limit];
                if ($path !== '') {
                    $args[] = '--';
                    $args[] = $path;
                }
                break;
            case 'diff':
                $args = ['diff', '--no-color'];
                if (!empty($input['cached'])) {
                    $args[] = '--cached';
                }
                if ($path !== '') {
                    $args[] = '--';
                    $args[] = $path;
                }
                break;
            case 'show':
                $ref = self::safe_token((string) ($input['ref'] ?? 'HEAD'));
                if ($ref === '') {
                    return new WP_Error('sgap_git_ref', 'The ref must be a plain commit, tag or branch name.');
                }
                $args = ['show', '--stat', '--no-color', $ref];
                break;
            case 'commit':
                if (empty($input['confirm'])) {
                    return new WP_Error('sgap_git_confirm', 'A commit needs confirm=true: say what is being committed first.');
                }
                $message = self::message((string) ($input['message'] ?? ''));
                if ($message === '') {
                    return new WP_Error('sgap_git_message', 'A commit needs a message.');
                }
                $args = ['commit'];
                if (!array_key_exists('all', $input) || !empty($input['all'])) {
                    $args[] = '-a';
                }
                $args[] = '-m';
                $args[] = $message;
                break;
            case 'push':
                if (empty($input['confirm'])) {
                    return new WP_Error('sgap_git_confirm', 'A push needs confirm=true: say what is being pushed first.');
                }
                $remote = self::safe_token((string) ($input['remote'] ?? 'origin')) ?: 'origin';
                $branch = self::safe_token((string) ($input['branch'] ?? ''));
                if ($branch === '') {
                    return new WP_Error('sgap_git_branch', 'A push needs a branch.');
                }
                $args = ['push', '--no-color', $remote, $branch];
                break;
            default:
                return new WP_Error('sgap_git_action', 'Unknown action; use one of: ' . implode(', ', self::ACTIONS) . '.');
        }
        return ['args' => $args, 'label' => 'git ' . implode(' ', $args)];
    }

    /** Runs the action and answers with the exit code and the output git wrote. */
    public static function execute($input = null) {
        $input = is_array($input) ? $input : [];
        if (!self::is_repo()) {
            return new WP_Error('sgap_git_repo', 'The WordPress root (' . self::root() . ') is not a git repository, so there is nothing for git to run against.');
        }
        $action = (string) ($input['action'] ?? '');
        if ($action === 'push' && trim((string) ($input['branch'] ?? '')) === '') {
            $head = self::run(['rev-parse', '--abbrev-ref', 'HEAD']);
            if (is_wp_error($head)) {
                return $head;
            }
            if (!$head['ok'] || trim($head['output']) === '') {
                return new WP_Error('sgap_git_branch', 'Cannot read the current branch: ' . $head['output']);
            }
            $input['branch'] = trim($head['output']);
        }
        $command = self::command($input);
        if (is_wp_error($command)) {
            return $command;
        }
        $run = self::run($command['args']);
        if (is_wp_error($run)) {
            return $run;
        }
        return ['action' => $action, 'command' => $command['label']] + $run;
    }

    /**
     * Runs git with an argument array and returns exit code plus output. Output goes to
     * temporary files rather than pipes, so a long diff cannot deadlock the request.
     * @return array{ok: bool, exit_code: int, output: string}|WP_Error
     */
    public static function run(array $args) {
        if (!function_exists('proc_open')) {
            return new WP_Error('sgap_git_proc', 'proc_open is disabled on this server, so git cannot be started.');
        }
        $out = tempnam(sys_get_temp_dir(), 'sgapgit');
        $err = tempnam(sys_get_temp_dir(), 'sgapgit');
        if ($out === false || $err === false) {
            return new WP_Error('sgap_git_tmp', 'Could not create a temporary file for the git output.');
        }
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $out, 'w'],
            2 => ['file', $err, 'w'],
        ];
        $env = [
            'PATH' => (string) (getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin'),
            'LC_ALL' => 'C',
            'GIT_TERMINAL_PROMPT' => '0',
            'GIT_ASKPASS' => '',
            'GIT_PAGER' => 'cat',
            'GIT_EDITOR' => 'true',
        ];
        $command = array_merge(['git'], array_values(array_map('strval', $args)));
        $proc = @proc_open($command, $descriptors, $pipes, self::root(), $env);
        if (!is_resource($proc)) {
            @unlink($out);
            @unlink($err);
            return new WP_Error('sgap_git_start', 'git could not be started on this server. Is the binary installed and reachable by PHP?');
        }
        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }
        $started = microtime(true);
        $timed_out = false;
        $exit = -1;
        while (true) {
            $status = proc_get_status($proc);
            if (!$status['running']) {
                $exit = (int) $status['exitcode'];
                break;
            }
            if ((microtime(true) - $started) > self::TIMEOUT) {
                $timed_out = true;
                proc_terminate($proc, 9);
                break;
            }
            usleep(50000);
        }
        proc_close($proc);
        $stdout = (string) @file_get_contents($out);
        $stderr = (string) @file_get_contents($err);
        @unlink($out);
        @unlink($err);
        $text = trim($stdout . ($stderr !== '' ? (trim($stdout) !== '' ? "\n" : '') . $stderr : ''));
        if ($text === '') {
            $text = $timed_out ? 'git did not finish within ' . self::TIMEOUT . ' seconds.' : '(no output)';
        }
        if (strlen($text) > self::MAX_OUTPUT) {
            $text = substr($text, 0, self::MAX_OUTPUT) . "\n… (truncated)";
        }
        return ['ok' => !$timed_out && $exit === 0, 'exit_code' => $exit, 'output' => $text];
    }
}
