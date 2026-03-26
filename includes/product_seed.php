<?php
declare(strict_types=1);

/**
 * Initial catalogue (matches flyer.html). image_path relative to site root.
 * room_category: bedroom|living_room|sitting_room|dining|kitchen
 *
 * @return list<array{name:string,image_path:string,price_label:string,sort_order:int,room_category:string}>
 */
function hof_default_products(): array
{
    return [
        ['name' => '2 Seater Couch', 'image_path' => 'assets/products/a (1).jpeg', 'price_label' => 'R6 500', 'sort_order' => 10, 'room_category' => 'living_room'],
        ['name' => '8 Seater dining table + Chairs', 'image_path' => 'assets/products/a (6).jpeg', 'price_label' => 'R17 500', 'sort_order' => 20, 'room_category' => 'dining'],
        ['name' => 'Wall Decor', 'image_path' => 'assets/products/a (2).jpeg', 'price_label' => 'R3 500', 'sort_order' => 30, 'room_category' => 'living_room'],
        ['name' => '6 Seater Dining Set', 'image_path' => 'assets/products/a (3).jpeg', 'price_label' => 'R15 000', 'sort_order' => 40, 'room_category' => 'dining'],
        ['name' => 'TV Stand & Coffee Table Combo', 'image_path' => 'assets/products/a (4).jpeg', 'price_label' => 'R6 500', 'sort_order' => 50, 'room_category' => 'sitting_room'],
        ['name' => 'TV Stand & Coffee Table Set', 'image_path' => 'assets/products/a (12).jpeg', 'price_label' => 'R7 500', 'sort_order' => 60, 'room_category' => 'sitting_room'],
        ['name' => 'Wall Mounted TV Unit', 'image_path' => 'assets/products/a (11).jpeg', 'price_label' => 'R6 500', 'sort_order' => 70, 'room_category' => 'living_room'],
        ['name' => 'Queen Headboard + Pedestal', 'image_path' => 'assets/products/a (5).jpeg', 'price_label' => 'R5 500', 'sort_order' => 80, 'room_category' => 'bedroom'],
        ['name' => 'L-Shaped Couch', 'image_path' => 'assets/products/a (7).jpeg', 'price_label' => 'R8 500', 'sort_order' => 90, 'room_category' => 'living_room'],
        ['name' => 'King Headboard + Pedestals', 'image_path' => 'assets/products/a (8).jpeg', 'price_label' => 'R8 500', 'sort_order' => 100, 'room_category' => 'bedroom'],
        ['name' => 'Boucle L-Shaped Couch', 'image_path' => 'assets/products/a (9).jpeg', 'price_label' => 'R11 500', 'sort_order' => 110, 'room_category' => 'living_room'],
        ['name' => 'Moon Shaped Couch', 'image_path' => 'assets/products/a (13).jpeg', 'price_label' => 'R6 500', 'sort_order' => 120, 'room_category' => 'living_room'],
    ];
}
