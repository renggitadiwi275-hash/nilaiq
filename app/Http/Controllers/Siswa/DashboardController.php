<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Concerns\InteractsWithStudent;
use App\Http\Controllers\Controller;
use App\Services\StudentInsightService;

class DashboardController extends Controller
{
    use InteractsWithStudent;

    /** Dashboard siswa sesuai mockup: seluruh angka berasal dari database. */
    public function index(StudentInsightService $insights, \App\Services\DeadlineReminderService $reminders)
    {
        $student = $this->student();
        $reminders->remind($student);

        return view('siswa.dashboard', $insights->build($student) + ['student' => $student]);
    }
}
