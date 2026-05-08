<?php

declare(strict_types=1);

namespace Platform\Shared\DTO;

abstract readonly class AbstractDTO implements \Stringable
{
    public function toArray(): array
    {
        $result = [];

        foreach ((new \ReflectionClass($this))->getProperties() as $property) {
            $property->setAccessible(true);
            $value = $property->getValue($this);

            if ($value instanceof \BackedEnum) {
                $value = $value->value;
            } elseif ($value instanceof \DateTimeInterface) {
                $value = $value->format(DATE_ATOM);
            } elseif ($value instanceof self) {
                $value = $value->toArray();
            } elseif (\is_array($value)) {
                $value = array_map(
                    static fn (mixed $item): mixed => $item instanceof self ? $item->toArray() : $item,
                    $value,
                );
            }

            $result[$property->getName()] = $value;
        }

        return $result;
    }

    public function toJson(int $flags = JSON_THROW_ON_ERROR): string
    {
        return json_encode($this->toArray(), $flags);
    }

    public function __toString(): string
    {
        return $this->toJson();
    }

    public function with(array $overrides): static
    {
        $current = $this->toArray();

        /** @var array<string, mixed> $merged */
        $merged = [...$current, ...$overrides];

        return new static(...$merged);
    }
}
