<?php

namespace App\Livewire\Admin\Roles;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Built-in and custom roles; each opens on its own page (Editor) to change what it may do.
 */
#[Layout('layouts::app')]
#[Title('Roles & permissions')]
class Index extends Component
{
    use InteractsWithApi;

    public ?string $deleteId = null;

    public function askDelete(string $roleId): void
    {
        $this->deleteId = $roleId;
        $this->dispatch('open-dialog', 'delete-role');
    }

    public function delete(): void
    {
        if ($this->deleteId === null) {
            return;
        }

        $this->callApi(fn () => $this->api()->endpoint('roles')->delete($this->deleteId), toastErrors: true, onSuccess: function (): void {
            $this->deleteId = null;
            $this->dispatch('close-dialog', 'delete-role');
            $this->toast('success', __('Role deleted'));
        });
    }

    public function render(): View
    {
        return view('livewire.admin.roles.index', [
            'roles' => $this->api()->endpoint('roles')->all(memoize: false),
        ]);
    }
}
