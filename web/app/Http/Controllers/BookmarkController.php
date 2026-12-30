<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBookmarkRequest;
use App\Models\Scholarship;
use App\Models\UserScholarshipFlag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookmarkController extends Controller
{
    public function index(Request $request): View
    {
        $flags = UserScholarshipFlag::with('scholarship')
            ->where('user_id', $request->user()->id)
            ->where('is_bookmarked', true)
            ->latest('updated_at')
            ->get()
            ->filter(static fn (UserScholarshipFlag $flag): bool => $flag->scholarship !== null);

        return view('bookmarks.index', [
            'flags' => $flags,
        ]);
    }

    public function toggle(Request $request, Scholarship $scholarship): RedirectResponse
    {
        $request->validate(['is_bookmarked' => ['sometimes', 'boolean']]);
        $saved = DB::transaction(function () use ($request, $scholarship): bool {
            // Serialize writes even when no flag exists yet.
            $user = $request->user();
            $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $flag = UserScholarshipFlag::firstOrNew([
                'user_id' => $user->id,
                'scholarship_id' => $scholarship->id,
            ], ['priority_level' => 'MEDIUM', 'application_status' => 'SAVED']);

            $desired = $request->has('is_bookmarked')
                ? $request->boolean('is_bookmarked')
                : ! $flag->is_bookmarked;

            if (! $flag->exists && ! $desired) {
                return false;
            }
            if ($desired && $flag->application_status === 'UNMARKED') {
                $flag->application_status = 'SAVED';
            }
            $flag->is_bookmarked = $desired;
            $flag->save();

            return $desired;
        }, 3);

        return back()->with('status', $saved ? 'Disimpan ke Bookmark.' : 'Bookmark dihapus.');
    }

    public function update(UpdateBookmarkRequest $request, Scholarship $scholarship): RedirectResponse
    {
        $flag = UserScholarshipFlag::where('user_id', $request->user()->id)
            ->where('scholarship_id', $scholarship->id)
            ->where('is_bookmarked', true)
            ->firstOrFail();

        $flag->update($request->validated());

        return redirect()
            ->route('bookmarks.index')
            ->with('status', 'Perubahan bookmark tersimpan.');
    }

    public function destroy(Request $request, Scholarship $scholarship): RedirectResponse
    {
        UserScholarshipFlag::where('user_id', $request->user()->id)
            ->where('scholarship_id', $scholarship->id)
            ->delete();

        return redirect()
            ->route('bookmarks.index')
            ->with('status', 'Bookmark dihapus.');
    }
}
