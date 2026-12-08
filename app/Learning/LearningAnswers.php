<?php

namespace App\Learning;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class LearningAnswers
{
    public static function save(Request $request, User $user, string $exercise): void
    {
        $data = $request->validate(['answer' => ['present', 'nullable', 'string', 'max:10000']]);
        $now = now();

        DB::table('learning_answers')->upsert([[
            'user_id' => $user->id,
            'exercise' => $exercise,
            'answer' => $data['answer'] ?? '',
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['user_id', 'exercise'], ['answer', 'updated_at']);
    }
}
