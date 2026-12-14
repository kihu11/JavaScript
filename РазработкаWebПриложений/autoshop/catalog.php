<?php
// Справочники: услуги, марки/модели и расчёт ориентировочной цены (BYN) и срока

// Услуга => базовая цена (BYN) и время работы (часы)
$SERVICES = [
    'Замена масла и фильтра'       => ['price' => 60,  'hours' => 1],
    'Замена тормозных колодок'     => ['price' => 120, 'hours' => 2],
    'Замена свечей зажигания'      => ['price' => 50,  'hours' => 1],
    'Диагностика двигателя'        => ['price' => 70,  'hours' => 1.5],
    'Диагностика подвески'         => ['price' => 50,  'hours' => 1],
    'Ремонт подвески'              => ['price' => 350, 'hours' => 6],
    'Замена ремня ГРМ'             => ['price' => 450, 'hours' => 5],
    'Шиномонтаж (комплект)'        => ['price' => 80,  'hours' => 1.5],
    'Заправка кондиционера'        => ['price' => 90,  'hours' => 1.5],
    'Покраска кузовного элемента'  => ['price' => 500, 'hours' => 16],
];

// Класс марки: во сколько раз дороже и дольше обслуживание
$CLASSES = [
    'econom'  => ['price' => 0.9, 'time' => 1.0],
    'middle'  => ['price' => 1.0, 'time' => 1.0],
    'premium' => ['price' => 1.4, 'time' => 1.25],
];

$BRANDS = [
    'Lada'          => ['class' => 'econom',  'models' => ['Granta', 'Vesta', 'Largus', 'Niva Legend']],
    'Geely'         => ['class' => 'econom',  'models' => ['Coolray', 'Atlas', 'Emgrand']],
    'Kia'           => ['class' => 'econom',  'models' => ['Rio', 'Ceed', 'Sportage']],
    'Hyundai'       => ['class' => 'econom',  'models' => ['Solaris', 'Elantra', 'Tucson', 'Creta']],
    'Renault'       => ['class' => 'econom',  'models' => ['Logan', 'Sandero', 'Duster', 'Megane']],
    'Volkswagen'    => ['class' => 'middle',  'models' => ['Polo', 'Golf', 'Passat', 'Tiguan']],
    'Skoda'         => ['class' => 'middle',  'models' => ['Rapid', 'Octavia', 'Superb', 'Kodiaq']],
    'Toyota'        => ['class' => 'middle',  'models' => ['Corolla', 'Camry', 'RAV4']],
    'Ford'          => ['class' => 'middle',  'models' => ['Fiesta', 'Focus', 'Mondeo', 'Kuga']],
    'BMW'           => ['class' => 'premium', 'models' => ['3 Series', '5 Series', 'X3', 'X5']],
    'Mercedes-Benz' => ['class' => 'premium', 'models' => ['C-Class', 'E-Class', 'GLC', 'GLE']],
    'Audi'          => ['class' => 'premium', 'models' => ['A4', 'A6', 'Q5', 'Q7']],
];

// Цена = база услуги × коэффициент класса марки × (1.15, если машине больше 15 лет)
// Срок = часы услуги × коэффициент класса × (1.2, если машине больше 15 лет)
function estimate(string $service, string $brand, int $year): array {
    global $SERVICES, $CLASSES, $BRANDS;
    if (!isset($SERVICES[$service])) throw new Exception('Выберите услугу');
    if (!isset($BRANDS[$brand])) throw new Exception('Выберите марку');
    if ($year < 1995 || $year > (int)date('Y')) throw new Exception('Выберите год выпуска');

    $c = $CLASSES[$BRANDS[$brand]['class']];
    $old = (int)date('Y') - $year > 15;
    $price = $SERVICES[$service]['price'] * $c['price'] * ($old ? 1.15 : 1);
    $hours = $SERVICES[$service]['hours'] * $c['time'] * ($old ? 1.2 : 1);
    return ['price' => round($price), 'hours' => round($hours * 2) / 2];
}
