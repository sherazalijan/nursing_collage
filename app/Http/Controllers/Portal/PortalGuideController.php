<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PortalGuideController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = Auth::guard('tenant')->user();
        $roles = $user ? $user->roles()->pluck('slug')->all() : [];

        $defaultSection = match (true) {
            in_array('college_admin', $roles, true) => 'admin',
            in_array('hr', $roles, true) => 'hr',
            in_array('teacher', $roles, true) || in_array('clinical_instructor', $roles, true) => 'faculty',
            in_array('accountant', $roles, true) => 'finance',
            in_array('student', $roles, true) || in_array('parent', $roles, true) => 'student_parent',
            default => 'all',
        };

        $hasStaffProfile = $user
            && Schema::connection('tenant')->hasTable('staff_profiles')
            && DB::connection('tenant')->table('staff_profiles')->where('user_id', $user->id)->exists();

        return view('portal.guide', [
            'college' => $request->attributes->get('tenant'),
            'user' => $user,
            'roles' => $roles,
            'hasStaffProfile' => $hasStaffProfile,
            'defaultSection' => $request->query('section', $defaultSection),
        ]);
    }
}
