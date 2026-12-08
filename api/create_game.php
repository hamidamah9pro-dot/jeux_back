<?php
require_once 'headers.php';

if (file_exists(__DIR__ . '/../config/db.php')) {
    require_once __DIR__ . '/../config/db.php';
} elseif (file_exists(__DIR__ . '/config/db.php')) {
    require_once __DIR__ . '/config/db.php';
}

use App\Models\Game;
use App\Models\User;
use Illuminate\Database\Capsule\Manager as DB;

try {
    $data = getJsonInput();
    if (!is_array($data)) {
        $data = [];
    }

    $username = cleanUsername($data['username'] ?? '');

    if ($username === '') {
        sendResponse([
            'success' => false,
            'message' => 'Le pseudo est requis.'
        ], 400);
    }

    $result = DB::connection()->getPdo() ? DB::transaction(function () use ($username) {
        $user = User::create([
            'username' => $username,
            'avatar' => avatarFor($username),
        ]);

        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $maxIndex = strlen($alphabet) - 1;

        do {
            $roomCode = '';
            for ($i = 0; $i < 5; $i++) {
                $roomCode .= $alphabet[random_int(0, $maxIndex)];
            }
        } while (Game::where('room_code', $roomCode)->exists());

        $game = Game::create([
            'room_code' => $roomCode,
            'status' => 'waiting',
        ]);

        $game->users()->attach($user->id, ['is_host' => true]);

        return [
            'room_code' => $game->room_code,
            'game_id' => $game->id,
            'user' => $user,
            'is_host' => true,
        ];
    }) : null;

    if ($result === null) {
        sendResponse([
            'success' => false,
            'message' => 'Connexion à la base de données indisponible.'
        ], 500);
    }

    sendResponse([
        'success' => true,
        'room_code' => $result['room_code'],
        'game_id' => $result['game_id'],
        'user' => $result['user'],
        'is_host' => $result['is_host'],
    ]);
} catch (\Throwable $e) {
    error_log('Create game error: ' . $e->getMessage());
    sendResponse([
        'success' => false,
        'message' => 'Erreur serveur lors de la création du salon.'
    ], 500);
}
