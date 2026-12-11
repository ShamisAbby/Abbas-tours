<?php

namespace App\Http\Controllers\Admin;

use App\Models\Subscriber;
use App\Services\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends AdminController
{
    public function index(Request $r): View
    {
        $status = (string) $r->query('status', '');
        $q = trim((string) $r->query('q', ''));
        $rows = Subscriber::query()
            ->when(isset(Subscriber::STATUSES[$status]), fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where('email', 'like', "%$q%"))
            ->latest()->paginate($this->perPage())->withQueryString();

        return view('admin.subscribers.index', [
            'title' => 'Newsletter', 'rows' => $rows, 'status' => $status,
            'counts' => Subscriber::query()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status')->all(),
        ]);
    }

    /** CSV of confirmed subscribers only (the only ones you may email). */
    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['email', 'confirmed_at', 'source']);
            Subscriber::query()->where('status', 'confirmed')->orderBy('id')->each(fn ($s) => fputcsv($out, [$s->email, $s->confirmed_at?->toDateTimeString(), $s->source]));
            fclose($out);
        }, 'newsletter-subscribers-'.date('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function destroy(Subscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();
        Activity::log('subscriber.deleted', 'Deleted newsletter subscriber '.$subscriber->email, 'subscriber', $subscriber->id);

        return $this->ok('admin.subscribers.index', 'Subscriber deleted.');
    }
}
