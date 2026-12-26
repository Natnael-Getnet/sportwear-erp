<?php

namespace App\Models\Concerns;

/**
 * One record of the table can be the default (is_default = 1),
 * e.g. "Walk-in Customer" pre-selected on new Sales Invoices.
 * Marking a record as default un-marks the previous one.
 */
trait HasDefault
{
    protected static function bootHasDefault(): void
    {
        static::saved(function (self $model) {
            if ($model->is_default) {
                static::whereKeyNot($model->getKey())->where('is_default', true)->update(['is_default' => false]);
            }
        });
    }

    public static function defaultId(): ?int
    {
        return static::where('is_default', true)->value('id');
    }
}
