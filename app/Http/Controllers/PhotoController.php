<?php

namespace App\Http\Controllers;

use App\Models\KaihLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhotoController extends Controller
{
    public function show(Request $request, KaihLog $log): StreamedResponse
    {
        $user = $request->user();
        $student = $log->student;

        $allowed = false;
        if ($user->hasRole('admin')) {
            $allowed = true;
        } elseif ($student->user_id === $user->id) {
            $allowed = true;
        } elseif ($user->teacher) {
            $teacher = $user->teacher;
            if ($student->classroom && $student->classroom->homeroom_teacher_id === $teacher->id) {
                $allowed = true;
            }
            if ($teacher->is_bk) {
                $allowed = true;
            }
        }

        abort_unless($allowed && $log->photo_path && Storage::disk('local')->exists($log->photo_path), 403);

        return Storage::disk('local')->response($log->photo_path);
    }
}
