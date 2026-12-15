<?php

namespace App\Kitchen;

final class Recipes
{
    public const PRESETS = [
        ['name' => 'Trứng sốt cà chua', 'minutes' => 20, 'servings' => 2, 'ingredients' => [['name' => 'Trứng', 'quantity' => 3, 'unit' => 'quả'], ['name' => 'Cà chua', 'quantity' => 200, 'unit' => 'g']]],
        ['name' => 'Canh rau cải', 'minutes' => 20, 'servings' => 2, 'ingredients' => [['name' => 'Rau cải', 'quantity' => 300, 'unit' => 'g']]],
        ['name' => 'Đậu phụ sốt nấm', 'minutes' => 25, 'servings' => 2, 'ingredients' => [['name' => 'Đậu phụ', 'quantity' => 300, 'unit' => 'g'], ['name' => 'Nấm', 'quantity' => 150, 'unit' => 'g']]],
        ['name' => 'Thịt kho', 'minutes' => 45, 'servings' => 4, 'ingredients' => [['name' => 'Thịt heo', 'quantity' => 500, 'unit' => 'g'], ['name' => 'Trứng', 'quantity' => 4, 'unit' => 'quả']]],
        ['name' => 'Salad dưa leo', 'minutes' => 15, 'servings' => 2, 'ingredients' => [['name' => 'Dưa leo', 'quantity' => 300, 'unit' => 'g'], ['name' => 'Cà chua', 'quantity' => 200, 'unit' => 'g']]],
        ['name' => 'Cơm chiên rau củ', 'minutes' => 25, 'servings' => 2, 'ingredients' => [['name' => 'Cơm', 'quantity' => 400, 'unit' => 'g'], ['name' => 'Cà rốt', 'quantity' => 100, 'unit' => 'g'], ['name' => 'Trứng', 'quantity' => 2, 'unit' => 'quả']]],
    ];
}
