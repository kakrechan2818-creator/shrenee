<?php

function admin_room_image_path(array $room): string
{
    static $fallbacks = [
        1 => 'img/room1.jpg', 2 => 'img/room2.jpg', 3 => 'img/room3.jpg',
        4 => 'img/room4.jpg', 5 => 'img/room5.jpg', 6 => 'img/room6.jpg',
        7 => 'img/room7.jpg', 8 => 'img/room8.jpg', 9 => 'img/room9.jpg',
        10 => 'img/room10.jpg', 11 => 'img/room11.jpg', 12 => 'img/room12.jpg',
        13 => 'img/delux.jpg', 14 => 'img/room13.jpg', 15 => 'img/Executive.jpg',
        16 => 'img/Presidential.jpg', 17 => 'img/room15.jpg', 18 => 'img/room12.jpg',
        19 => 'img/room13.jpg', 20 => 'img/room3.jpg', 21 => 'img/room4.jpg',
        22 => 'img/room5.jpg', 23 => 'img/room6.jpg', 24 => 'img/room7.jpg',
        25 => 'img/room15.jpg',
    ];

    $root = dirname(__DIR__);
    $candidates = [];
    if (!empty($room['image'])) {
        $candidates[] = (string)$room['image'];
    }
    $candidates[] = $fallbacks[(int)($room['id'] ?? 0)] ?? '';
    $candidates[] = 'img/room1.jpg';

    foreach ($candidates as $candidate) {
        if ($candidate !== '' && is_file($root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $candidate))) {
            return $candidate;
        }
    }

    return 'img/room1.jpg';
}
