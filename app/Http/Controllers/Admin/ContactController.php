<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Tin nhắn từ form liên hệ: xem, đánh dấu đã đọc, xóa. · [TV4]
 */
class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $filters = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['unread', 'read'])],
        ])->valid();

        $contacts = Contact::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $keyword): void {
                $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword).'%';
                $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhere('message', 'like', $pattern));
            })
            ->when(($filters['status'] ?? null) === 'unread', fn (Builder $query) => $query->where('is_read', false))
            ->when(($filters['status'] ?? null) === 'read', fn (Builder $query) => $query->where('is_read', true))
            // Tin chưa đọc lên đầu, sau đó tới tin mới nhất
            ->orderBy('is_read')
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.contacts.index', ['contacts' => $contacts, 'filters' => $filters]);
    }

    public function show(Contact $contact): View
    {
        return view('admin.contacts.show', ['contact' => $contact]);
    }

    public function markRead(Contact $contact): RedirectResponse
    {
        $contact->is_read = true;
        $contact->save();

        return back()->with('success', "Đã đánh dấu đã đọc tin của {$contact->name}.");
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();

        return redirect()->route('admin.contacts.index')->with('success', "Đã xóa tin nhắn của {$contact->name}.");
    }
}
