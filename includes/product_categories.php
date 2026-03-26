<?php
declare(strict_types=1);

/**
 * @return array<string, array{label: string, icon: string}>
 */
function hof_product_categories(): array
{
    return [
        'bedroom' => ['label' => 'Bedroom', 'icon' => 'fa-solid fa-bed'],
        'living_room' => ['label' => 'Living room', 'icon' => 'fa-solid fa-couch'],
        'sitting_room' => ['label' => 'Sitting room', 'icon' => 'fa-solid fa-chair'],
        'dining' => ['label' => 'Dining', 'icon' => 'fa-solid fa-bowl-food'],
        'kitchen' => ['label' => 'Kitchen', 'icon' => 'fa-solid fa-utensils'],
    ];
}

/** @return list<string> */
function hof_product_category_slugs(): array
{
    return array_keys(hof_product_categories());
}

function hof_normalize_room_category(?string $v): string
{
    $v = (string) $v;
    $allowed = hof_product_category_slugs();

    return in_array($v, $allowed, true) ? $v : 'living_room';
}
