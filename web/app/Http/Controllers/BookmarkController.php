<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBookmarkRequest;
use App\Models\Scholarship;
use App\Models\UserScholarshipFlag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $userId = $request->user()->id;

        $flag = UserScholarshipFlag::where('user_id', $userId)
            ->where('scholarship_id', $scholarship->id)
            ->first();

        if ($flag && $flag->is_bookmarked) {
            $flag->update(['is_bookmarked' => false]);
            $message = 'Bookmark dihapus.';
        } elseif ($flag) {
            $flag->update([
                'is_bookmarked' => true,
                'application_status' => $flag->application_status === 'UNMARKED'
                    ? 'SAVED'
                    : $flag->application_status,
            ]);
            $message = 'Disimpan ke Bookmark.';
        } else {
            UserScholarshipFlag::create([
                'user_id' => $userId,
                'scholarship_id' => $scholarship->id,
                'is_bookmarked' => true,
                'priority_level' => 'MEDIUM',
                'application_status' => 'SAVED',
                'personal_notes' => null,
            ]);
            $message = 'Disimpan ke Bookmark.';
        }

        return back()->with('status', $message);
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
