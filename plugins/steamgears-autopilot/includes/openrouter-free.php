<?php
/**
 * 7.114.0 (P40): free AI rotation over OpenRouter.
 *
 * With an OpenRouter key the text AI rotates over OpenRouter's free models (id ending in `:free`,
 * prompt and completion price 0). Measured 8/12 2026: steamgears.eu's generation gave 0 of 3 drafts,
 * all `MWAPI: HTTP 401`. Free models are rate limited (about 50 requests a day without credit,
 * about 1 000 with at least 10 USD on the account), so a model that answers 402/408/429/5xx or
 * refuses the request waits 10 minutes and the next one is tried. A refused key (401/403) stops at
 * once: every other model would be refused the same way.
 */

if (!defined('ABSPATH')) {
    exit;
}

class SGAP_OpenRouter {
    const URL = 'https://openrouter.ai/api/v1';
    const FALLBACK = 'openrouter/free';
    const CATALOG = 'sgap_openrouter_free_models';
    /** 7.120.5: model => supported_parameters from the catalog, so a call only goes to models that can answer it. */
    const CAPS = 'sgap_openrouter_free_caps';
    const COOLDOWN = 'sgap_openrouter_cooldown';
    const COOLDOWN_SECONDS = 600;
    /** 7.123.4: a model that answered nothing (tiny or reasoning-only models) rests longer than one that was merely busy. */
    const EMPTY_COOLDOWN_SECONDS = 3600;
    const MAX_TRIES = 4;
    /** 7.123.3: a call that has any free model left still gets at least this many attempts. */
    const MIN_TRIES = 2;
    /** 7.123.5: rounds of MAX_TRIES models per call, and the seconds after which no new round starts. */
    const MAX_ROUNDS = 2;
    /** 7.123.7: models whose id declares fewer billions of parameters are left out of the rotation. */
    const MIN_PARAMS_B = 3;
    const ROUND_BUDGET_SECONDS = 45;
    /** Option, not transient: the rotation pointer must survive a cleared object cache. */
    const NEXT = 'sgap_openrouter_next';

    public static function api_key(): string {
        return SGAP_AI::bearer((string) SGAP_Settings::get('openrouter_api_key'));
    }

    public static function configured(): bool {
        return self::api_key() !== '';
    }

    /** @return array<string,string> */
    public static function headers(string $key): array {
        return [
            'Authorization' => 'Bearer ' . $key,
            'Content-Type' => 'application/json',
            'HTTP-Referer' => home_url('/'),
            'X-Title' => 'Steamgears Autopilot',
        ];
    }

    /**
     * 7.118.0 (P45): key test for the dashboard, the notices and the status ability. GET /key reads
     * the key's own record (label, limit, usage) and spends nothing. Before this the AI key test
     * always asked MWAPI, so a site on OpenRouter showed "MWAPI refused the key" (measured 10/12).
     * @return array{ok: ?bool, message: string}
     */
    public static function check(): array {
        $key = self::api_key();
        if ($key === '') {
            return ['ok' => null, 'message' => 'No OpenRouter key saved.'];
        }
        $response = wp_remote_get(self::URL . '/key', ['timeout' => 20, 'redirection' => 0, 'headers' => self::headers($key)]);
        if (is_wp_error($response)) {
            return ['ok' => false, 'message' => 'Could not check the OpenRouter key: ' . $response->get_error_message()];
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code === 401 || $code === 403) {
            return ['ok' => false, 'message' => 'OpenRouter refused the key (HTTP ' . $code . '). Create a new key at openrouter.ai/keys and paste it alone in Settings → Keys.'];
        }
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($code !== 200 || !is_array($body) || !is_array($body['data'] ?? null)) {
            return ['ok' => false, 'message' => 'Could not check the OpenRouter key: OpenRouter answered HTTP ' . $code . '.'];
        }
        $data = $body['data'];
        $limit = $data['limit'] ?? null;
        $left = is_numeric($limit) ? ' Credit left: ' . round((float) $limit - (float) ($data['usage'] ?? 0), 2) . '.' : '';
        return ['ok' => true, 'message' => 'OpenRouter key works; the free models rotate.' . $left];
    }

    /** A free model: the id ends in :free and both prices are 0. */
    public static function is_free(array $row): bool {
        $id = (string) ($row['id'] ?? '');
        $price = (array) ($row['pricing'] ?? []);
        return str_ends_with($id, ':free')
            && is_numeric($price['prompt'] ?? null) && (float) $price['prompt'] == 0.0
            && is_numeric($price['completion'] ?? null) && (float) $price['completion'] == 0.0;
    }

    /**
     * The free model ids, sorted, with openrouter/free last. Cached 12 hours; when the list cannot
     * be read the last good list is kept, and without one only the meta-router is used.
     * @return string[]
     */
    public static function free_models(bool $fresh = false): array {
        $cached = get_transient(self::CATALOG);
        if (!$fresh && is_array($cached) && $cached) {
            return array_values($cached);
        }
        $response = wp_remote_get(self::URL . '/models', ['timeout' => 20, 'redirection' => 0]);
        $ids = [];
        $caps = [];
        if (!is_wp_error($response) && (int) wp_remote_retrieve_response_code($response) === 200) {
            $body = json_decode((string) wp_remote_retrieve_body($response), true);
            foreach ((array) ($body['data'] ?? []) as $row) {
                if (is_array($row) && self::is_free($row)) {
                    $ids[] = (string) $row['id'];
                    if (is_array($row['supported_parameters'] ?? null)) {
                        $caps[(string) $row['id']] = array_values(array_map('strval', $row['supported_parameters']));
                    }
                }
            }
        }
        if (!$ids) {
            // 7.123.1: capabilities unknown - remember that for an hour, so suited() does not fetch on every call.
            if (!is_array(get_transient(self::CAPS))) {
                set_transient(self::CAPS, [], HOUR_IN_SECONDS);
            }
            return is_array($cached) && $cached ? array_values($cached) : [self::FALLBACK];
        }
        sort($ids, SORT_STRING);
        $ids = array_values(array_diff(array_unique($ids), [self::FALLBACK]));
        $ids[] = self::FALLBACK;
        set_transient(self::CATALOG, $ids, 12 * HOUR_IN_SECONDS);
        set_transient(self::CAPS, $caps, 12 * HOUR_IN_SECONDS);
        return $ids;
    }

    /**
     * 7.120.5: only the models that support what the request asks for (response_format, tools).
     * Measured 15/12 2026 on steamgears.eu: 2 of 4 articles failed because the rotation picked a
     * tool-call-only model ("response_format is not supported") and a reasoning model that answered
     * nothing. A model the catalog says nothing about is kept (unknown is not refused), and so is the
     * openrouter/free meta-router. If nothing would be left, the full list is used as before.
     * @return string[]
     */
    public static function suited(array $models, array $body): array {
        $models = self::sized($models);
        $need = [];
        if (!empty($body['response_format'])) {
            $need[] = 'response_format';
        }
        if (!empty($body['tools'])) {
            $need[] = 'tools';
        }
        $caps = get_transient(self::CAPS);
        if ($need && !is_array($caps)) {
            // 7.123.1: a catalog cached without capabilities (lost CAPS transient or cached before 7.120.5)
            // is fetched again once, otherwise JSON calls reach tool-call-only models. Measured 17-18/12 2026
            // on steamgears.eu and photonsleep.com: "response_format is not supported by the toolcall model".
            self::free_models(true);
            $caps = get_transient(self::CAPS);
        }
        if (!$need || !is_array($caps) || !$caps) {
            return array_values($models);
        }
        $kept = array_values(array_filter($models, function ($m) use ($caps, $need) {
            if ($m === self::FALLBACK || !isset($caps[$m]) || !is_array($caps[$m])) {
                return true;
            }
            return !array_diff($need, $caps[$m]);
        }));
        return array_diff($kept, [self::FALLBACK]) ? $kept : array_values($models);
    }

    /**
     * 7.123.7: leave out models that declare a size under MIN_PARAMS_B billion parameters in their id
     * (liquid/lfm-3-1.7b:free). Measured on steamgears.eu: it answered nothing on 23/12, 25/12 and 29/12, and every
     * hour's cooldown (7.123.4) still lets it use one of the four tries per run. A model whose id says nothing about
     * size is kept, and so is openrouter/free; if nothing else would be left, the list is returned as it was.
     * @return string[]
     */
    public static function sized(array $models): array {
        $models = array_values($models);
        $kept = array_values(array_filter($models, function ($m) {
            $name = (string) substr((string) strrchr('/' . $m, '/'), 1);
            if ($m === self::FALLBACK || !preg_match('/(?<![A-Za-z\d.])(\d+(?:\.\d+)?)b(?![A-Za-z])/i', $name, $hit)) {
                return true;
            }
            return (float) $hit[1] >= self::MIN_PARAMS_B;
        }));
        return array_diff($kept, [self::FALLBACK]) ? $kept : $models;
    }

    /** @return array<string,int> model => until (unix time) */
    private static function cooling(): array {
        $now = time();
        $list = get_transient(self::COOLDOWN);
        return array_filter(is_array($list) ? $list : [], fn($until) => (int) $until > $now);
    }

    private static function cool(string $model, int $seconds = self::COOLDOWN_SECONDS): void {
        $list = self::cooling();
        $list[$model] = time() + $seconds;
        $longest = max(array_map(fn($until) => (int) $until - time(), $list));
        set_transient(self::COOLDOWN, $list, max(self::COOLDOWN_SECONDS, $longest));
    }

    /**
     * Models to try for one call: start at the next one in turn, skip those in cooldown, at most four.
     * @return string[]
     */
    public static function pick(array $models): array {
        $models = array_values($models);
        if (!$models) {
            return [];
        }
        $start = ((int) get_option(self::NEXT, 0)) % count($models);
        update_option(self::NEXT, $start + 1, false);
        $cooling = self::cooling();
        $order = array_merge(array_slice($models, $start), array_slice($models, 0, $start));
        $ready = array_values(array_filter($order, fn($m) => !isset($cooling[$m])));
        // 7.123.3: in a burst (one generation run = several calls) the 10-minute cooldowns used up the list, so the
        // last article got ONE attempt ("1 free model tried ... gave an empty answer", measured 23/12 on steamgears.eu
        // with 14 of 15 models free of cooldown a few minutes later). A call with at least one ready model borrows the
        // soonest-expiring short cooldowns up to MIN_TRIES. Day-long cooldowns ("not supported") are never borrowed,
        // and with nothing ready the call still waits for the next run (every model busy = no call).
        if ($ready && count($ready) < self::MIN_TRIES) {
            $borrow = array_values(array_filter($order, fn($m) => isset($cooling[$m]) && (int) $cooling[$m] - time() <= self::COOLDOWN_SECONDS));
            usort($borrow, fn($a, $b) => (int) $cooling[$a] <=> (int) $cooling[$b]);
            $ready = array_merge($ready, array_slice($borrow, 0, self::MIN_TRIES - count($ready)));
        }
        return array_slice($ready, 0, self::MAX_TRIES);
    }

    /**
     * One chat completion over the free rotation, decoded like SGAP_AI::chat_completions().
     * @return array|WP_Error
     */
    public static function chat(array $body, int $timeout = 120, string $who = 'OpenRouter') {
        $key = self::api_key();
        if ($key === '') {
            return new WP_Error('sgap_ai_key', 'Add your OpenRouter key under Settings → Keys.');
        }
        $models = self::pick(self::suited(self::free_models(), $body));
        if (!$models) {
            return new WP_Error('sgap_ai_busy', "{$who}: every free model is busy right now - the next run tries again.", ['status' => 429]);
        }
        $last = null;
        $tried = 0;
        $tried_models = [];
        $started = microtime(true);
        // 7.123.5: when every model of a round fails, a second round tries the next ready ones. Measured 27/12 2026:
        // 4 of 4 sources failed on rate limits and empty answers and the run wrote 0 drafts, with 15 free models in the catalog.
        // The failed ones are cooling by now, so pick() hands out others; no new round after ROUND_BUDGET_SECONDS.
        for ($round = 1; $round <= self::MAX_ROUNDS; $round++) {
            if ($round > 1) {
                if (microtime(true) - $started >= self::ROUND_BUDGET_SECONDS) {
                    break;
                }
                $models = array_values(array_diff(self::pick(self::suited(self::free_models(), $body)), $tried_models));
                if (!$models) {
                    break;
                }
            }
            foreach ($models as $model) {
                $tried_models[] = $model;
                $tried++;
                $body['model'] = $model;
                $response = wp_remote_post(self::URL . '/chat/completions', [
                    'timeout' => $timeout,
                    'redirection' => 0,
                    'headers' => self::headers($key),
                    'body' => wp_json_encode($body),
                ]);
                $decoded = SGAP_AI::decode($response, $who);
                $empty = false;
                if (!is_wp_error($decoded)) {
                    $text = $decoded['choices'][0]['message'] ?? null;
                    if (is_array($text) && (trim((string) ($text['content'] ?? '')) !== '' || !empty($text['tool_calls']))) {
                        update_option('sgap_openrouter_last', ['model' => (string) ($decoded['model'] ?? $model), 'at' => time()], false);
                        return $decoded;
                    }
                    $decoded = new WP_Error('sgap_ai_http', "{$who}: {$model} gave an empty answer", ['status' => 200]);
                    $empty = true;
                }
                $data = $decoded->get_error_data();
                $status = is_array($data) ? (int) ($data['status'] ?? 0) : 0;
                if ($status === 401 || $status === 403) {
                    return $decoded; // a refused key: every model would say the same
                }
                // 7.123.1: "not supported" will not fix itself in 10 minutes - keep that model out for a day.
                // 7.123.4: an empty answer is a trait of the model (measured 23/12 and 25/12 on steamgears.eu: liquid/lfm-3-1.7b:free
                // answered nothing in two runs, because a 10-minute rest put it back in the next call) - rest it for an hour.
                self::cool($model, stripos($decoded->get_error_message(), "not supported") !== false ? DAY_IN_SECONDS : ($empty ? self::EMPTY_COOLDOWN_SECONDS : self::COOLDOWN_SECONDS));
                $last = $decoded;
                $last_model = $model;
            }
        }
        if ($last === null) {
            return new WP_Error('sgap_ai_busy', "{$who}: no free model answered.", ['status' => 429]);
        }
        // 7.120.6: say how many models were tried and which one failed last, so "Provider returned error"
        // is no longer the whole story. The original text is kept, so the credit and key checks still match.
        $text = $last->get_error_message();
        if (str_starts_with($text, "{$who}: ")) {
            $text = substr($text, strlen($who) + 2);
        }
        if (str_starts_with($text, "{$last_model} ")) {
            $text = substr($text, strlen($last_model) + 1);
        }
        $count = $tried === 1 ? '1 free model' : "{$tried} free models";
        return new WP_Error($last->get_error_code(), "{$who}: {$count} tried, last {$last_model}: {$text}", $last->get_error_data());
    }
}
