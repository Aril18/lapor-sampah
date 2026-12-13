<?php

namespace App\Http\Controllers;

use App\Models\AccountNotice;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NoticeController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['unread' => ['nullable', 'boolean'], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = AccountNotice::query()->where('user_id', $request->user()->id);
        if ($data['unread'] ?? false) $query->whereNull('read_at');
        $items = $query->latest('id')->paginate(20)->withQueryString();
        return Inertia::render('Notices/Index', ['unreadOnly' => (bool) ($data['unread'] ?? false), 'notices' => [
            'data' => $items->getCollection()->map(fn ($item) => ['id' => $item->id, 'message' => $item->message, 'parameters' => $item->parameters,
                'url' => $item->target, 'read' => $item->read_at !== null, 'time' => $item->created_at->toIso8601String(), 'readUrl' => route('notices.read', $item)]),
            'previousUrl' => $items->previousPageUrl(), 'nextUrl' => $items->nextPageUrl(),
        ]]);
    }

    public function read(Request $request, int $notice)
    {
        $item = AccountNotice::query()->where('user_id', $request->user()->id)->findOrFail($notice);
        AccountNotice::query()->whereKey($item->id)->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);
        return to_route('notices.index');
    }

    public function readAll(Request $request)
    {
        AccountNotice::query()->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);
        return to_route('notices.index')->with('success', __('Semua notifikasi ditandai dibaca.'));
    }
}
