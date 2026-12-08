<?php

namespace App\Http\Controllers\Admin;

use App\Models\Faq;
use App\Services\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqController extends AdminController
{
    public function index(): View
    {
        return view('admin.faqs.index', [
            'title' => 'General FAQs',
            'rows' => Faq::query()->orderBy('group_name')->orderBy('sort_order')->orderBy('id')->get(),
            'groups' => Faq::query()->whereNotNull('group_name')->distinct()->orderBy('group_name')->pluck('group_name')->all(),
        ]);
    }

    private function data(Request $r): array
    {
        $d = $this->check($r, ['question' => 'required|string|max:300', 'answer' => 'required|string|max:5000', 'group_name' => 'nullable|string|max:80', 'sort_order' => 'nullable|integer']);

        return ['question' => $d['question'], 'answer' => $d['answer'], 'group_name' => ($d['group_name'] ?? '') ?: 'Allgemein', 'sort_order' => (int) ($d['sort_order'] ?? 0), 'is_visible' => $r->boolean('is_visible')];
    }

    public function store(Request $r): RedirectResponse
    {
        $f = Faq::query()->create($this->data($r));
        Activity::log('faq.created', 'Created FAQ', 'faq', $f->id);

        return $this->ok('admin.faqs.index', 'Question added.');
    }

    public function update(Request $r, Faq $faq): RedirectResponse
    {
        $faq->update($this->data($r));
        Activity::log('faq.updated', 'Updated FAQ "'.str_limit($faq->question, 60).'"', 'faq', $faq->id);

        return $this->ok('admin.faqs.index', 'Question saved.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();
        Activity::log('faq.deleted', 'Deleted FAQ "'.str_limit($faq->question, 60).'"', 'faq', $faq->id);

        return $this->ok('admin.faqs.index', 'Question deleted.');
    }
}
