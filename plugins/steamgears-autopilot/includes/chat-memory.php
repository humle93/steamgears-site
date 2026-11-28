<?php

if (!defined('ABSPATH')) exit;

final class SGAP_Chat_Memory {
    const META = 'sgap_chat_memory';
    const RECENT = 20;
    const MAX_CHARS = 16000;

    public static function context(array $history, string $memory): array {
        $older = array_slice($history, 0, max(0, count($history) - self::RECENT));
        $memory = self::remember($memory, $older);
        $context = [];
        if ($memory !== '') {
            $context[] = ['role' => 'user', 'content' =>
                "Uddrag fra tidligere samtale. Brug dem som baggrund, og følg den aktuelle besked.\n\n" . $memory];
        }
        foreach (array_slice($history, -self::RECENT) as $turn) {
            if (in_array($turn['role'] ?? '', ['user', 'assistant'], true) && trim((string) ($turn['content'] ?? '')) !== '') {
                $context[] = ['role' => $turn['role'], 'content' => (string) $turn['content']];
            }
        }
        return $context;
    }

    public static function remember(string $memory, array $turns): string {
        foreach ($turns as $turn) {
            $role = $turn['role'] ?? '';
            $text = trim((string) ($turn['content'] ?? ''));
            if ($text === '' || !in_array($role, ['user', 'assistant'], true)) {
                continue;
            }
            $excerpt = mb_strlen($text) > 1400 ? mb_substr($text, 0, 1050) . ' […] ' . mb_substr($text, -300) : $text;
            $memory .= "\n\n" . ($role === 'user' ? 'Bruger: ' : 'Assistent: ') . $excerpt;
        }
        return trim(mb_substr($memory, -self::MAX_CHARS));
    }
}
