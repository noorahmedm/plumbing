<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Server-side input validation engine.
 */
final class Validator
{
    private array $errors = [];
    private array $validated = [];

    public function __construct(private readonly array $data)
    {
    }

    public static function make(array $data, array $rules): array
    {
        $v = new self($data);
        $v->validate($rules);
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        return $v->validated();
    }

    public function validate(array $rules): self
    {
        foreach ($rules as $field => $ruleString) {
            $ruleList = is_array($ruleString) ? $ruleString : explode('|', (string) $ruleString);
            $rawValue = $this->data[$field] ?? null;
            $value = is_string($rawValue) ? trim($rawValue) : $rawValue;
            $isNullable = in_array('nullable', $ruleList, true);

            if ($isNullable && ($value === null || $value === '')) {
                $this->validated[$field] = null;
                continue;
            }

            foreach ($ruleList as $rule) {
                if ($rule === 'nullable' || $rule === '') {
                    continue;
                }
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $this->applyRule($field, $value, $name, $param);
            }

            if (!isset($this->errors[$field])) {
                $this->validated[$field] = $value;
            }
        }
        return $this;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        return $this->validated;
    }

    private function applyRule(string $field, mixed $value, string $rule, ?string $param): void
    {
        $label = ucwords(str_replace('_', ' ', $field));

        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || $value === []) {
                    $this->addError($field, "{$label} is required.");
                }
                break;

            case 'email':
                if ($value !== '' && $value !== null && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "{$label} must be a valid email address.");
                }
                break;

            case 'min':
                $min = (int) $param;
                if (mb_strlen((string) $value) < $min) {
                    $this->addError($field, "{$label} must be at least {$min} characters.");
                }
                break;

            case 'max':
                $max = (int) $param;
                if (mb_strlen((string) $value) > $max) {
                    $this->addError($field, "{$label} must not exceed {$max} characters.");
                }
                break;

            case 'numeric':
                if (!is_numeric($value)) {
                    $this->addError($field, "{$label} must be a valid number.");
                }
                break;

            case 'integer':
                if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->addError($field, "{$label} must be an integer.");
                }
                break;

            case 'in':
                $allowed = explode(',', (string) $param);
                if (!in_array((string) $value, $allowed, true)) {
                    $this->addError($field, "{$label} has an invalid selection.");
                }
                break;

            case 'gstin':
                $gstin = strtoupper((string) $value);
                if ($gstin !== '' && !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gstin)) {
                    $this->addError($field, "{$label} must be a valid 15-character Indian GSTIN.");
                }
                break;

            case 'pan':
                $pan = strtoupper((string) $value);
                if ($pan !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
                    $this->addError($field, "{$label} must be a valid 10-character PAN.");
                }
                break;

            case 'pincode':
                if ((string) $value !== '' && !preg_match('/^[1-9][0-9]{5}$/', (string) $value)) {
                    $this->addError($field, "{$label} must be a valid 6-digit Indian pincode.");
                }
                break;

            case 'ifsc':
                $ifsc = strtoupper((string) $value);
                if ($ifsc !== '' && !preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
                    $this->addError($field, "{$label} must be a valid 11-character IFSC code.");
                }
                break;

            case 'alpha_dash':
                if (!preg_match('/^[a-zA-Z0-9_-]+$/', (string) $value)) {
                    $this->addError($field, "{$label} may only contain letters, numbers, dashes, and underscores.");
                }
                break;
        }
    }

    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }
}
