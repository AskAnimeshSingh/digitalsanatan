<?php

namespace App\Admin;

/** Declarative form field used by the generic admin CRUD. */
class Field
{
    public array $options = [];

    public array $rules = [];

    public string $help = '';

    public bool $full = false;

    public mixed $default = null;

    public array $fields = []; // repeater sub fields

    private function __construct(public string $type, public string $name, public string $label) {}

    public static function __callStatic(string $type, array $args): self
    {
        [$name, $label] = [$args[0], $args[1] ?? ucwords(str_replace(['_id', '_'], ['', ' '], $args[0]))];
        $field = new self($type, $name, $label);
        $field->full = in_array($type, ['textarea', 'richtext', 'gallery', 'repeater', 'lines'], true);

        return $field;
    }

    public function rules(array|string $rules): self
    {
        $this->rules = is_string($rules) ? explode('|', $rules) : $rules;

        return $this;
    }

    public function required(): self
    {
        $this->rules[] = 'required';

        return $this;
    }

    public function options(array|\Closure $options): self
    {
        $this->options = $options instanceof \Closure ? $options() : $options;

        return $this;
    }

    public function help(string $help): self
    {
        $this->help = $help;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    public function full(): self
    {
        $this->full = true;

        return $this;
    }

    public function sub(array $fields): self
    {
        $this->fields = $fields;

        return $this;
    }

    public function isRequired(): bool
    {
        return in_array('required', $this->rules, true);
    }

    public function validation(): array
    {
        $rules = $this->rules;
        if (! $this->isRequired()) {
            array_unshift($rules, 'nullable');
        }

        $typed = match ($this->type) {
            'number', 'money' => ['numeric', 'min:0'],
            'email' => ['email', 'max:190'],
            'date', 'datetime' => ['date'],
            'time' => ['date_format:H:i'],
            'select' => $this->options ? ['in:'.implode(',', array_keys($this->options))] : [],
            'text', 'slug' => ['string', 'max:500'],
            'textarea', 'richtext', 'lines' => ['string', 'max:100000'],
            'url' => ['string', 'max:500', 'regex:~^(https?://|/|#|mailto:|tel:)~i'],
            default => [],
        };

        return array_merge($rules, $typed);
    }
}
