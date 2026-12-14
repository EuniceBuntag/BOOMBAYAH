<?php
/**
 * File: core/Validator.php
 * Server-side input validation. Usage:
 *   $data = Validator::check($request->all(), [
 *       'email' => 'required|email|max:190',
 *       'price' => 'required|numeric|gt:0',
 *   ]);
 * Returns only the validated fields, or throws HttpException (422) with a
 * message for every invalid field. Client-side checks are only a convenience.
 */
declare(strict_types=1);

final class Validator
{
    public static function check(array $input, array $rules, array $labels = []): array
    {
        $errors = [];
        $clean = [];

        foreach ($rules as $field => $ruleString) {
            $rulesList = explode('|', $ruleString);
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $value = $input[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $isEmpty = $value === null || $value === '' || (is_array($value) && !$value);

            if ($isEmpty) {
                if (in_array('required', $rulesList, true)) {
                    $errors[$field] = "$label is required.";
                } elseif (in_array('bool', $rulesList, true)) {
                    $clean[$field] = false;
                } else {
                    $clean[$field] = null;
                }
                continue;
            }

            foreach ($rulesList as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $error = self::apply($name, $param, $value, $label, $input);
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
            if (!isset($errors[$field])) {
                $clean[$field] = self::cast($rulesList, $value);
            }
        }

        if ($errors) {
            throw HttpException::validation($errors, 'Please correct the highlighted fields.');
        }
        return $clean;
    }

    private static function apply(string $name, ?string $param, mixed $value, string $label, array $input): ?string
    {
        $str = is_scalar($value) ? (string) $value : '';
        return match ($name) {
            'required', 'nullable', 'string' => is_array($value) ? "$label must be text." : null,
            'email'   => filter_var($str, FILTER_VALIDATE_EMAIL) ? null : "$label must be a valid e-mail address.",
            'min'     => mb_strlen($str) >= (int) $param ? null : "$label must be at least $param characters.",
            'max'     => mb_strlen($str) <= (int) $param ? null : "$label must not exceed $param characters.",
            'numeric' => is_numeric($value) ? null : "$label must be a number.",
            'decimal' => is_numeric($value) ? null : "$label must be a number.",
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.",
            'gt'      => (is_numeric($value) && (float) $value > (float) $param) ? null : "$label must be greater than $param.",
            'gte'     => (is_numeric($value) && (float) $value >= (float) $param) ? null : "$label must be at least $param.",
            'lte'     => (is_numeric($value) && (float) $value <= (float) $param) ? null : "$label must not exceed $param.",
            'in'      => in_array($str, explode(',', (string) $param), true) ? null : "$label has an invalid value.",
            'date'    => self::isDate($str, 'Y-m-d') ? null : "$label must be a valid date (YYYY-MM-DD).",
            'datetime'=> (self::isDate($str, 'Y-m-d H:i:s') || self::isDate($str, 'Y-m-d\TH:i') || self::isDate($str, 'Y-m-d H:i'))
                            ? null : "$label must be a valid date and time.",
            'time'    => preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $str) ? null : "$label must be a valid time (HH:MM).",
            'phone'   => preg_match('/^\+?[0-9][0-9\s\-]{6,19}$/', $str) ? null : "$label must be a valid phone number.",
            'password'=> self::passwordProblem($str) === null ? null : "$label needs " . self::passwordProblem($str) . '.',
            'same'    => ($str === (string) ($input[$param] ?? null)) ? null : "$label does not match.",
            'bool'    => null,
            default   => null,
        };
    }

    private static function cast(array $rules, mixed $value): mixed
    {
        if (in_array('bool', $rules, true)) {
            return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
        }
        if (in_array('integer', $rules, true)) {
            return (int) $value;
        }
        foreach ($rules as $rule) {
            if (str_starts_with($rule, 'decimal:')) {
                return round((float) $value, (int) substr($rule, 8));
            }
        }
        if (in_array('numeric', $rules, true)) {
            return round((float) $value, 2);
        }
        if (in_array('datetime', $rules, true)) {
            return date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', (string) $value)));
        }
        return $value;
    }

    private static function isDate(string $value, string $format): bool
    {
        $d = DateTime::createFromFormat($format, $value);
        return $d !== false && $d->format($format) === $value;
    }

    /** Strong-password policy. Returns what is missing (e.g. "an uppercase letter and a number"), or null when strong. */
    public static function passwordProblem(string $v): ?string
    {
        $missing = [];
        if (mb_strlen($v) < 8)               { $missing[] = 'at least 8 characters'; }
        if (!preg_match('/[A-Z]/', $v))      { $missing[] = 'an uppercase letter'; }
        if (!preg_match('/[a-z]/', $v))      { $missing[] = 'a lowercase letter'; }
        if (!preg_match('/\d/', $v))         { $missing[] = 'a number'; }
        if (!preg_match('/[^A-Za-z0-9]/', $v)) { $missing[] = 'a special character'; }
        if (!$missing) {
            return null;
        }
        $last = array_pop($missing);
        return $missing ? implode(', ', $missing) . ' and ' . $last : $last;
    }
}
