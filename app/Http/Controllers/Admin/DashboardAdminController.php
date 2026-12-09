<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardAdminController extends Controller
{
    public const ROLES = [
        'petugas' => 'Petugas Desa/Kelurahan',
        'kepala_desa' => 'Kepala Desa/Kelurahan',
        'admin' => 'Administrator',
    ];

    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $counts = User::query()->selectRaw('role, COUNT(*) AS total')->groupBy('role')->pluck('total', 'role');
        $active = User::query()->where('aktif', true)->selectRaw('role, COUNT(*) AS total')->groupBy('role')->pluck('total', 'role');
        $accounts = User::query()->orderByDesc('created_at')->orderByDesc('id')->limit(5)
            ->get(['id', 'name', 'email', 'role', 'aktif', 'created_at']);
        $regionCount = DB::table('wilayah')->count();
        $faqCounts = Faq::query()
            ->whereNull('merged_into_id')
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $faqStats = [
            'total' => (int) $faqCounts->sum(),
            'published' => (int) $faqCounts->get('published', 0),
            'waiting' => (int) $faqCounts->get('menunggu_review', 0)
                + (int) $faqCounts->get('menunggu_tanggapan', 0),
        ];

        return view('pages.dashboard.admin', [
            'counts' => $counts,
            'active' => $active,
            'accounts' => $accounts,
            'roles' => self::ROLES,
            'regionCount' => $regionCount,
            'faqStats' => $faqStats,
        ]);
    }

    public function show(User $user): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return view('pages.dashboard.admin-detail', ['account' => $user->load('wilayah'), 'roles' => self::ROLES]);
    }

    public function access(): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return view('pages.dashboard.admin-access');
    }
}
