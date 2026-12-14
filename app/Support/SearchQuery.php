<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Database\Query\Expression as ExpressionContract;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Grammar;
use Illuminate\Http\Request;

use function is_numeric;
use function is_string;
use function mb_substr;
use function preg_replace;
use function str_contains;
use function str_replace;
use function strrpos;
use function substr;
use function trim;

/**
 * Shared server-side search query normalization, wildcard escaping, and
 * safe LIKE filtering across web controllers and API endpoints.
 */
final class SearchQuery {
    public const int MAX_LENGTH = 100;

    public const string ESCAPE_CHAR = '!';

    public static function normalize(mixed $raw, int $maxLength = self::MAX_LENGTH): string {
        $text = is_string($raw) ? $raw : (is_numeric($raw) ? (string) $raw : '');
        $trimmed = trim($text);
        if ($trimmed === '') {
            return '';
        }

        $collapsed = preg_replace('/\s+/u', ' ', $trimmed) ?? $trimmed;

        return mb_substr($collapsed, 0, $maxLength);
    }

    public static function fromRequest(Request $request, string $key = 'search', int $maxLength = self::MAX_LENGTH): string {
        return self::normalize($request->input($key, ''), $maxLength);
    }

    public static function escapeLike(string $term): string {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
    }

    public static function likePattern(string $term): string {
        return '%' . self::escapeLike($term) . '%';
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function whereLike(Builder $query, string $column, string $term, string $boolean = 'and'): Builder {
        $normalized = self::normalize($term);
        if ($normalized === '') {
            return $query;
        }

        $connection = $query->getConnection();
        $operator = $connection instanceof Connection && $connection->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $expression = new class($column, $operator) implements ExpressionContract {
            public function __construct(
                private readonly string $column,
                private readonly string $operator,
            ) {
            }

            public function getValue(Grammar $grammar): string {
                $wrapped = $grammar->wrap($this->column);
                $escape = SearchQuery::ESCAPE_CHAR;

                return "$wrapped {$this->operator} ? escape '$escape'";
            }
        };

        return $query->whereRaw($expression, [self::likePattern($normalized)], $boolean);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $columns
     * @return Builder<TModel>
     */
    public static function applyToColumns(Builder $query, string $term, array $columns): Builder {
        $normalized = self::normalize($term);
        if ($normalized === '' || $columns === []) {
            return $query;
        }

        return $query->where(static function (Builder $inner) use ($normalized, $columns): void {
            foreach ($columns as $index => $column) {
                if (str_contains($column, '.')) {
                    $lastDot = (int) strrpos($column, '.');
                    $relation = substr($column, 0, $lastDot);
                    $relatedColumn = substr($column, $lastDot + 1);
                    $callback = static fn (Builder $rel): Builder => self::whereLike($rel, $relatedColumn, $normalized);

                    if ($index === 0) {
                        $inner->whereHas($relation, $callback);
                    } else {
                        $inner->orWhereHas($relation, $callback);
                    }

                    continue;
                }

                self::whereLike($inner, $column, $normalized, $index === 0 ? 'and' : 'or');
            }
        });
    }
}
