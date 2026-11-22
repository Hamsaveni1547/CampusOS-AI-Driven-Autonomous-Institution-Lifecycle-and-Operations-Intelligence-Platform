<?php

namespace App\Livewire\Announcements;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The announcements list: publish, schedule, withdraw and delete. Writing happens on the Compose page.
 */
#[Layout('layouts::app')]
#[Title('Post announcements')]
class Manage extends Component
{
    use InteractsWithApi;

    #[Url(except: '')]
    public string $status = '';

    public function publish(string $id): void
    {
        $this->callApi(fn () => $this->api()->post('announcements/'.$id.'/publish'), onSuccess: fn ($response) => $this->toast('success', (string) $response->data('message')));
    }

    public function withdraw(string $id): void
    {
        $this->callApi(fn () => $this->api()->post('announcements/'.$id.'/withdraw'), onSuccess: fn () => $this->toast('success', __('Announcement withdrawn')));
    }

    public function delete(string $id): void
    {
        $this->callApi(fn () => $this->api()->delete('announcements/'.$id), onSuccess: fn () => $this->toast('success', __('Draft deleted')));
    }

    public function render(): View
    {
        return view('livewire.announcements.manage', [
            'items' => (array) $this->api()->withoutCache(fn () => $this->api()->get('announcements', ['filter' => array_filter(['status' => $this->status])]))->data(),
        ]);
    }
}
