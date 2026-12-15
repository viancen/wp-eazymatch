<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts\Fields;

/**
 * Boom met vinkjes (competenties, fasen, statussen). `treeroot_id` kiest een tak; zonder is het de hele boom.
 */
final class CheckTreeField extends AccountField
{
    protected mixed $value = [];

    /** @var (callable(): array<mixed>)|null */
    private $provider;

    /**
     * @param array<string, mixed>   $config
     * @param callable(): array<mixed> $provider de hele boom
     */
    public function __construct(array $config, callable $provider)
    {
        parent::__construct($config);
        $this->provider = $provider;
    }

    public function template(): string
    {
        return 'checktree';
    }

    public function setValue(mixed $value): void
    {
        $this->value = is_array($value) ? array_values($value) : [];
    }

    public function detectPostValue(): void
    {
        $value = self::posted($this->name());
        $this->setValue(is_array($value) ? array_map('intval', array_filter($value, 'is_numeric')) : []);
    }

    /** @return list<int|string> */
    public function selected(): array
    {
        return is_array($this->value) ? array_map('strval', $this->value) : [];
    }

    /** @return list<array<string, mixed>> */
    public function items(): array
    {
        $tree = ($this->provider)();
        $root = (int) $this->getConfig('treeroot_id', 0);
        if ($root === 0) {
            return array_values($tree);
        }

        return array_values(self::subtree($tree, $root) ?? []);
    }

    /** @param array<mixed> $items @return array<mixed>|null */
    private static function subtree(array $items, int $root): ?array
    {
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            if ((int) ($item['id'] ?? 0) === $root) {
                return is_array($item['children'] ?? null) ? $item['children'] : [];
            }
            if (is_array($item['children'] ?? null)) {
                $found = self::subtree($item['children'], $root);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }
}
