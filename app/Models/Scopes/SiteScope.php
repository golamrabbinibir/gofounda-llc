<?php

namespace App\Models\Scopes;

use App\Support\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** Keeps each storefront (SITE_MODE=ads / llc) to its own categories and products in web requests. */
class SiteScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! Site::scoped()) {
            return;
        }

        $slugs = Site::LLC_CATEGORIES;
        $isCategory = $model->getTable() === 'categories';

        if ($isCategory) {
            Site::isLlc() ? $builder->whereIn('slug', $slugs) : $builder->whereNotIn('slug', $slugs);

            return;
        }

        // products: the hidden placeholder used by custom invoices must stay visible in both modes
        $ids = fn ($q) => $q->select('id')->from('categories')->whereIn('slug', $slugs);
        $builder->where(function ($q) use ($ids) {
            if (Site::isLlc()) {
                $q->whereIn('category_id', $ids)->orWhere('slug', 'custom-invoice-item');
            } else {
                $q->whereNull('category_id')->orWhereNotIn('category_id', $ids);
            }
        });
    }
}
