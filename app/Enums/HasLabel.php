<?php

namespace App\Enums;

trait HasLabel
{
    public function label(): string
    {
        return __('enum.'.class_basename(self::class).'.'.$this->value);
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
