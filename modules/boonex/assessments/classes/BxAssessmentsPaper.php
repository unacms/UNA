<?php defined('BX_DOL') or die('hack attempt');

class BxAssessmentsPaper
{
    const MAX_QUESTIONS = 30;
    const MAX_OPTIONS = 6;

    public static function text($value, int $max): string
    {
        if (!is_string($value) || !preg_match('//u', $value)) {
            return '';
        }
        $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
        return get_mb_len($value) <= $max ? $value : '';
    }

    public static function number($value, int $max = 4294967295): int
    {
        return is_string($value) && preg_match('/^(0|[1-9][0-9]{0,9})$/D', $value) && (int)$value <= $max ? (int)$value : -1;
    }

    public static function questions($items): array
    {
        if (!is_array($items) || !array_is_list($items) || count($items) > self::MAX_QUESTIONS) {
            return [];
        }
        $questions = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                return [];
            }
            $prompt = self::text($item['prompt'] ?? null, 500);
            $weight = self::number($item['weight'] ?? null, 5);
            if ($prompt === '' || $weight < 1) {
                return [];
            }
            $options = [];
            $correct = [];
            if (($item['type'] ?? '') === 'choice') {
                $options = self::options($item['options'] ?? null);
                $correct = self::selection($item['correct'] ?? null, $options);
                if (!$correct) {
                    return [];
                }
            } elseif (($item['type'] ?? '') !== 'written') {
                return [];
            }
            $questions[] = compact('prompt', 'weight', 'options', 'correct');
        }
        return $questions;
    }

    private static function options($input): array
    {
        if (!is_array($input) || count($input) > self::MAX_OPTIONS || !array_is_list($input)) {
            return [];
        }
        $options = [];
        foreach ($input as $i => $raw) {
            if (!is_string($raw) || !preg_match('//u', $raw) || get_mb_len($raw) > 160) {
                return [];
            }
            $label = trim($raw);
            if ($label !== '') {
                $options[$i] = $label;
            }
        }
        return count(array_unique($options)) === count($options) && count($options) >= 2 ? $options : [];
    }

    private static function selection($input, array $options): array
    {
        if (!is_array($input) || count($input) > count($options) || !array_is_list($input)) {
            return [];
        }
        $result = [];
        foreach ($input as $value) {
            $index = self::number($value, self::MAX_OPTIONS - 1);
            if (!isset($options[$index]) || in_array($index, $result, true)) {
                return [];
            }
            $result[] = $index;
        }
        sort($result);
        return $result;
    }

    public static function answers(array $questions, $input): array
    {
        if (!is_array($input) || count($input) !== count($questions)) {
            return [];
        }
        $answers = [];
        foreach ($questions as $i => $question) {
            $value = $input[$i] ?? null;
            $answer = $question['options'] ? self::selection($value, $question['options']) : self::text($value, 4000);
            if ($answer === [] || $answer === '') {
                return [];
            }
            $answers[] = $answer;
        }
        return $answers;
    }

    public static function scores(array $questions, array $answers, $marks): array
    {
        if (!is_array($marks)) {
            return [];
        }
        $scores = [];
        foreach ($questions as $i => $question) {
            if ($question['options']) {
                $scores[] = $answers[$i] === $question['correct'] ? $question['weight'] : 0;
                continue;
            }
            $points = self::number($marks[$i] ?? null, $question['weight']);
            if ($points < 0) {
                return [];
            }
            $scores[] = $points;
        }
        return $scores;
    }

    public static function result(array $questions, int $points, int $pass): array
    {
        $total = array_sum(array_column($questions, 'weight'));
        $percent = 100 * $points / $total;
        $passed = $percent >= $pass;
        $letter = match (true) {
            $percent >= 90 => 'A',
            $percent >= 80 => 'B',
            $percent >= 70 => 'C',
            $percent >= 60 => 'D',
            default => 'F',
        };
        return compact('points', 'total', 'percent', 'passed', 'letter');
    }
}
